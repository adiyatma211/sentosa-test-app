<?php

namespace App\Models;

use Database\Factories\TokenPackageFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TokenPackage extends Model
{
    /** @use HasFactory<TokenPackageFactory> */
    use HasFactory;

    public const STATUS_DRAFT = 'DRAFT';

    public const STATUS_ACTIVE = 'ACTIVE';

    public const STATUS_INACTIVE = 'INACTIVE';

    public const STATUS_ARCHIVED = 'ARCHIVED';

    protected $fillable = [
        'code',
        'name',
        'description',
        'token_amount',
        'price_amount',
        'price_currency',
        'display_order',
        'status',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'display_order' => 'integer',
            'price_amount' => 'integer',
            'token_amount' => 'integer',
        ];
    }

    public static function availableStatuses(): array
    {
        return [
            self::STATUS_DRAFT,
            self::STATUS_ACTIVE,
            self::STATUS_INACTIVE,
            self::STATUS_ARCHIVED,
        ];
    }

    public static function creatableStatuses(): array
    {
        return [
            self::STATUS_DRAFT,
            self::STATUS_INACTIVE,
        ];
    }

    public static function transitionMap(): array
    {
        return [
            self::STATUS_DRAFT => [self::STATUS_ACTIVE, self::STATUS_INACTIVE, self::STATUS_ARCHIVED],
            self::STATUS_ACTIVE => [self::STATUS_INACTIVE],
            self::STATUS_INACTIVE => [self::STATUS_ACTIVE, self::STATUS_ARCHIVED],
            self::STATUS_ARCHIVED => [],
        ];
    }

    public function allowedNextStatuses(): array
    {
        return self::transitionMap()[$this->status] ?? [];
    }

    public function canTransitionTo(string $status): bool
    {
        return in_array($status, $this->allowedNextStatuses(), true);
    }

    public function isArchived(): bool
    {
        return $this->status === self::STATUS_ARCHIVED;
    }

    public function isPurchasable(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public function formattedPrice(): string
    {
        return $this->price_currency.' '.number_format($this->price_amount, 0, ',', '.');
    }

    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            self::STATUS_ACTIVE => 'badge-success badge-outline',
            self::STATUS_INACTIVE => 'badge-warning badge-outline',
            self::STATUS_ARCHIVED => 'badge-neutral',
            default => 'badge-ghost',
        };
    }
}
