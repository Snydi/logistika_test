<?php

namespace App\OpenApi;

/**
 * @OA\Info(
 *     title="Notification Service API",
 *     version="1.0.0",
 *     description="Microservice for bulk SMS/Email notification dispatch with priority queues, delivery tracking, and idempotent request handling."
 * )
 *
 * @OA\Server(
 *     url="/api/v1",
 *     description="API v1"
 * )
 *
 * @OA\Schema(
 *     schema="BulkNotificationRequest",
 *     required={"channel","message","priority","subscriber_ids"},
 *     @OA\Property(property="channel", type="string", enum={"sms","email"}, example="sms"),
 *     @OA\Property(property="message", type="string", example="Your verification code is 1234"),
 *     @OA\Property(property="priority", type="string", enum={"transactional","marketing"}, example="transactional"),
 *     @OA\Property(property="subscriber_ids", type="array", @OA\Items(type="string"), example={"user_1","user_2"})
 * )
 *
 * @OA\Schema(
 *     schema="BulkNotificationResponse",
 *     @OA\Property(property="batch_id", type="string", format="uuid", example="018e2d4a-1234-7000-8000-abc123456789"),
 *     @OA\Property(property="status", type="string", example="queued"),
 *     @OA\Property(property="queued_count", type="integer", example=100)
 * )
 *
 * @OA\Schema(
 *     schema="Notification",
 *     @OA\Property(property="id", type="string", format="uuid"),
 *     @OA\Property(property="batch_id", type="string", format="uuid"),
 *     @OA\Property(property="subscriber_id", type="string", example="user_1"),
 *     @OA\Property(property="status", type="string", enum={"queued","sent","delivered","dropped"}),
 *     @OA\Property(property="error", type="string", nullable=true),
 *     @OA\Property(property="attempts", type="integer", example=1),
 *     @OA\Property(property="created_at", type="string", format="date-time"),
 *     @OA\Property(property="updated_at", type="string", format="date-time")
 * )
 */
class ApiInfo {}
