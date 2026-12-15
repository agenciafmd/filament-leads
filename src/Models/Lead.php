<?php

declare(strict_types=1);

namespace Agenciafmd\Leads\Models;

use Agenciafmd\Admix\Traits\WithScopes;
use Agenciafmd\Leads\Database\Factories\LeadFactory;
use Agenciafmd\Leads\Services\LeadService;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\SoftDeletes;
use Override;
use OwenIt\Auditing\Auditable;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

#[UseFactory(LeadFactory::class)]
final class Lead extends Model implements AuditableContract
{
    use Auditable;

    /** @use HasFactory<LeadFactory> */
    use HasFactory;

    use Prunable;
    use SoftDeletes;
    use WithScopes;

    /**
     * @var array<string, 'asc'|'desc'>
     */
    protected array $defaultSort = [
        'is_active' => 'desc',
        'created_at' => 'desc',
        'name' => 'asc',
    ];

    /**
     * @return Builder<self>
     */
    public function prunable(): Builder
    {
        return self::query()
            ->where('deleted_at', '<=', today()->subDays(30));
    }

    /**
     * Os campos em ordem alfabética, porque o MySQL reorganiza as chaves do JSON ao gravar. Ao gravar, os campos
     * indexados são cortados no tamanho do índice.
     *
     * @return Attribute<array<string, string>|null, array<string, string>|null>
     */
    protected function fields(): Attribute
    {
        return Attribute::make(
            get: static function (mixed $value): ?array {
                $fields = is_string($value) ? json_decode($value, true) : null;

                if (! is_array($fields)) {
                    return null;
                }

                ksort($fields, SORT_NATURAL);

                return $fields;
            },
            set: static fn (?array $value): ?string => $value === null ? null : json_encode(LeadService::limitIndexedFields($value), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
        );
    }

    /**
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }
}
