<?php

namespace App\Services;

use App\Enums\AppSettingKey;
use App\Exceptions\Domain\SettingRuleException;
use App\Repositories\Contracts\AppSettingRepositoryInterface;

/**
 * Réglages de l'application, typés et bornés.
 */
class AppSettingService
{
    public const LAYING_DROP_MIN = 1;

    public const LAYING_DROP_MAX = 90;

    public function __construct(private readonly AppSettingRepositoryInterface $settings) {}

    /**
     * Seuil de chute de ponte, en % (15 par défaut).
     */
    public function layingDropThreshold(): int
    {
        return (int) $this->settings->get(AppSettingKey::LayingDropThreshold);
    }

    /**
     * @throws SettingRuleException
     */
    public function setLayingDropThreshold(int $percent): void
    {
        if ($percent < self::LAYING_DROP_MIN || $percent > self::LAYING_DROP_MAX) {
            throw SettingRuleException::outOfRange(self::LAYING_DROP_MIN, self::LAYING_DROP_MAX);
        }

        $this->settings->set(AppSettingKey::LayingDropThreshold, (string) $percent);
    }
}
