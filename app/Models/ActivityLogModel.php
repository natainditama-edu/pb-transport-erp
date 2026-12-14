<?php

namespace App\Models;

use CodeIgniter\I18n\Time;
use CodeIgniter\Model;

class ActivityLogModel extends Model
{
  protected $table         = 'activity_logs';
  protected $primaryKey    = 'id';
  protected $returnType    = 'array';
  protected $useTimestamps = false;
  protected $allowedFields = [
    'user_id',
    'action',
    'entity_name',
    'entity_id',
    'old_values',
    'new_values',
    'ip_address',
    'user_agent',
    'created_at',
  ];

  /**
   * @return list<array<string, mixed>>
   */
  public function listFilteredWithUsers(?string $action = null, int $limit = 250): array
  {
    $builder = $this->select('activity_logs.*, users.full_name as user_name, users.username')
      ->join('users', 'users.id = activity_logs.user_id', 'left')
      ->orderBy('activity_logs.id', 'DESC');

    if ($action !== null && $action !== '') {
      $builder->where('activity_logs.action', $action);
    }

    return $builder->findAll($limit);
  }

  /**
   * Append an immutable audit record for a state or master-data change.
   *
   * @param array<string, mixed>|null $oldValues
   * @param array<string, mixed>|null $newValues
   */
  public static function record(
    string $action,
    string $entityName,
    int $entityId,
    ?array $oldValues = null,
    ?array $newValues = null,
    ?int $actorUserId = null
  ): void {
    $request = service('request');
    $userId = $actorUserId ?? (session()->get('user_id') ? (int) session()->get('user_id') : null);

    $ip = '127.0.0.1';
    $ua = 'CLI';
    if (method_exists($request, 'getIPAddress')) {
      $ip = (string) ($request->getIPAddress() ?: '127.0.0.1');
    }
    if (method_exists($request, 'getUserAgent')) {
      $ua = substr((string) $request->getUserAgent(), 0, 255);
    }

    (new self())->insert([
      'user_id'     => $userId,
      'action'      => $action,
      'entity_name' => $entityName,
      'entity_id'   => $entityId,
      'old_values'  => $oldValues !== null ? json_encode($oldValues, JSON_UNESCAPED_UNICODE) : null,
      'new_values'  => $newValues !== null ? json_encode($newValues, JSON_UNESCAPED_UNICODE) : null,
      'ip_address'  => $ip,
      'user_agent'  => $ua,
      'created_at'  => Time::now()->format('Y-m-d H:i:s'),
    ]);
  }
}
