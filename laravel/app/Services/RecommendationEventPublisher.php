<?php

namespace App\Services;

use App\Models\RecommendationOutbox;
use PhpAmqpLib\Connection\AMQPStreamConnection;
use PhpAmqpLib\Message\AMQPMessage;
use PhpAmqpLib\Wire\AMQPTable;
use RuntimeException;
use Throwable;

class RecommendationEventPublisher
{
    public function publish(RecommendationOutbox $event): void
    {
        $config = config('services.recommendation_broker');
        $connection = null;
        $channel = null;

        try {
            $connection = new AMQPStreamConnection(
                $config['host'],
                (int) $config['port'],
                $config['user'],
                $config['password'],
                $config['vhost'],
            );
            $channel = $connection->channel();
            $channel->exchange_declare(
                $config['exchange'],
                'topic',
                false,
                true,
                false,
            );
            $channel->exchange_declare(
                'ecommerce.events.dlq',
                'fanout',
                false,
                true,
                false,
            );
            $channel->queue_declare(
                $config['queue'],
                false,
                true,
                false,
                false,
                false,
                new AMQPTable([
                    'x-dead-letter-exchange' => 'ecommerce.events.dlq',
                    'x-message-ttl' => 86400000,
                ]),
            );
            $channel->queue_bind($config['queue'], $config['exchange'], '#');
            $channel->queue_declare(
                $config['queue'].'.dlq',
                false,
                true,
                false,
                false,
                false,
                new AMQPTable([
                    'x-message-ttl' => 2592000000,
                ]),
            );
            $channel->queue_bind(
                $config['queue'].'.dlq',
                'ecommerce.events.dlq',
            );

            $message = new AMQPMessage(
                json_encode([
                    'event_id' => $event->event_id,
                    'type' => $event->type,
                    'timestamp' => $event->occurred_at->toIso8601String(),
                    'user_id' => $event->user_id,
                    'session_id' => $event->session_id,
                    'anonymous_id' => $event->anonymous_id,
                    'payload' => $event->payload,
                    'version' => $event->version,
                ], JSON_THROW_ON_ERROR),
                [
                    'content_type' => 'application/json',
                    'delivery_mode' => AMQPMessage::DELIVERY_MODE_PERSISTENT,
                    'message_id' => $event->event_id,
                    'timestamp' => $event->occurred_at->timestamp,
                ],
            );

            $channel->confirm_select();
            $channel->basic_publish($message, $config['exchange'], $event->type);
            $channel->wait_for_pending_acks_returns(5.0);
        } catch (Throwable $exception) {
            throw new RuntimeException(
                'Recommendation event could not be published to RabbitMQ.',
                previous: $exception,
            );
        } finally {
            if ($channel) {
                $channel->close();
            }
            if ($connection) {
                $connection->close();
            }
        }
    }
}
