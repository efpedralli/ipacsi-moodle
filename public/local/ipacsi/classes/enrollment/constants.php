<?php
namespace local_ipacsi\enrollment;

defined('MOODLE_INTERNAL') || die();

/**
 * Constants for the IPACSI enrollment module.
 */
class constants {
    public const FORM_STANDARD = 'standard';
    public const FORM_CEPACH_FULL = 'cepach_full';

    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_CANCELLED = 'cancelled';

    public const MODALITY_HYBRID_CURITIBA = 'hybrid_curitiba';
    public const MODALITY_ONLINE = 'online';

    public const PAYMENT_CASH_5 = 'cash_5_discount';
    public const PAYMENT_INSTALLMENTS_9X799 = 'installments_9x799';
    public const PAYMENT_INSTALLMENTS_12X640 = 'installments_12x640';
    public const PAYMENT_INSTALLMENTS_15X540 = 'installments_15x540';

    public const INVOICE_SELF = 'self';
    public const INVOICE_OTHER = 'other';

    public const DEGREE_DIPLOMA_AVAILABLE = 'degree_diploma_available';
    public const DEGREE_DIPLOMA_PENDING = 'degree_diploma_pending';
    public const DEGREE_NO_FREE = 'no_degree_free_course';

    /**
     * @return string[]
     */
    public static function form_types(): array {
        return [
            self::FORM_STANDARD,
            self::FORM_CEPACH_FULL,
        ];
    }

    /**
     * @return string[]
     */
    public static function statuses(): array {
        return [
            self::STATUS_PENDING,
            self::STATUS_APPROVED,
            self::STATUS_REJECTED,
            self::STATUS_CANCELLED,
        ];
    }

    /**
     * @return string[]
     */
    public static function course_modalities(): array {
        return [
            self::MODALITY_HYBRID_CURITIBA,
            self::MODALITY_ONLINE,
        ];
    }

    /**
     * @return string[]
     */
    public static function payment_options(): array {
        return [
            self::PAYMENT_CASH_5,
            self::PAYMENT_INSTALLMENTS_9X799,
            self::PAYMENT_INSTALLMENTS_12X640,
            self::PAYMENT_INSTALLMENTS_15X540,
        ];
    }

    /**
     * @return string[]
     */
    public static function invoice_responsible_options(): array {
        return [
            self::INVOICE_SELF,
            self::INVOICE_OTHER,
        ];
    }

    /**
     * @return string[]
     */
    public static function has_degree_options(): array {
        return [
            self::DEGREE_DIPLOMA_AVAILABLE,
            self::DEGREE_DIPLOMA_PENDING,
            self::DEGREE_NO_FREE,
        ];
    }

    /**
     * Whether degree_area is required for the given has_degree value.
     */
    public static function degree_area_required(?string $hasdegree): bool {
        return in_array($hasdegree, [
            self::DEGREE_DIPLOMA_AVAILABLE,
            self::DEGREE_DIPLOMA_PENDING,
        ], true);
    }
}
