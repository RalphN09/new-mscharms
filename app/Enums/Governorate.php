<?php

namespace App\Enums;

/**
 * Lebanon's governorates (muhafazat), including Keserwan-Jbeil (2017). Their districts and
 * main cities live in config/lebanon.php; delivery fees per governorate in `delivery_zones`.
 */
enum Governorate: string
{
    case Beirut = 'beirut';
    case MountLebanon = 'mount-lebanon';
    case KeserwanJbeil = 'keserwan-jbeil';
    case North = 'north';
    case Akkar = 'akkar';
    case Beqaa = 'beqaa';
    case BaalbekHermel = 'baalbek-hermel';
    case South = 'south';
    case Nabatieh = 'nabatieh';

    public function label(): string
    {
        return match ($this) {
            self::Beirut => 'Beirut',
            self::MountLebanon => 'Mount Lebanon',
            self::KeserwanJbeil => 'Keserwan-Jbeil',
            self::North => 'North',
            self::Akkar => 'Akkar',
            self::Beqaa => 'Beqaa',
            self::BaalbekHermel => 'Baalbek-Hermel',
            self::South => 'South',
            self::Nabatieh => 'Nabatieh',
        };
    }

    /**
     * District => cities and areas, as listed in config/lebanon.php.
     *
     * @return array<string, list<string>>
     */
    public function districts(): array
    {
        return config("lebanon.{$this->value}", []);
    }

    /**
     * The district a listed city belongs to, or null when it is not in this governorate's list.
     */
    public function districtOf(string $city): ?string
    {
        foreach ($this->districts() as $district => $cities) {
            if (in_array($city, $cities, true)) {
                return $district;
            }
        }

        return null;
    }
}
