<?php

namespace App\Enums;

enum EgyptGovernorate: string
{
    case Cairo = 'cairo';
    case Giza = 'giza';
    case Alexandria = 'alexandria';
    case Dakahlia = 'dakahlia';
    case RedSea = 'red_sea';
    case Beheira = 'beheira';
    case Fayoum = 'fayoum';
    case Gharbia = 'gharbia';
    case Ismailia = 'ismailia';
    case Menofia = 'menofia';
    case Minya = 'minya';
    case Qalyubia = 'qalyubia';
    case NewValley = 'new_valley';
    case Suez = 'suez';
    case Aswan = 'aswan';
    case Assiut = 'assiut';
    case BeniSuef = 'beni_suef';
    case PortSaid = 'port_said';
    case Damietta = 'damietta';
    case Sharqia = 'sharqia';
    case SouthSinai = 'south_sinai';
    case KafrElSheikh = 'kafr_el_sheikh';
    case Matrouh = 'matrouh';
    case Luxor = 'luxor';
    case Qena = 'qena';
    case NorthSinai = 'north_sinai';
    case Sohag = 'sohag';

    public function label(): string
    {
        return match ($this) {
            self::Cairo => 'القاهرة',
            self::Giza => 'الجيزة',
            self::Alexandria => 'الإسكندرية',
            self::Dakahlia => 'الدقهلية',
            self::RedSea => 'البحر الأحمر',
            self::Beheira => 'البحيرة',
            self::Fayoum => 'الفيوم',
            self::Gharbia => 'الغربية',
            self::Ismailia => 'الإسماعيلية',
            self::Menofia => 'المنوفية',
            self::Minya => 'المنيا',
            self::Qalyubia => 'القليوبية',
            self::NewValley => 'الوادي الجديد',
            self::Suez => 'السويس',
            self::Aswan => 'أسوان',
            self::Assiut => 'أسيوط',
            self::BeniSuef => 'بني سويف',
            self::PortSaid => 'بورسعيد',
            self::Damietta => 'دمياط',
            self::Sharqia => 'الشرقية',
            self::SouthSinai => 'جنوب سيناء',
            self::KafrElSheikh => 'كفر الشيخ',
            self::Matrouh => 'مطروح',
            self::Luxor => 'الأقصر',
            self::Qena => 'قنا',
            self::NorthSinai => 'شمال سيناء',
            self::Sohag => 'سوهاج',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];

        foreach (self::cases() as $governorate) {
            $options[$governorate->value] = $governorate->label();
        }

        return $options;
    }
}
