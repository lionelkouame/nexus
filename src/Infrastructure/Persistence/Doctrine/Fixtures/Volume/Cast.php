<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine\Fixtures\Volume;

/**
 * Who plays in the volume data: imaginary people, by structure and in a fixed order, so that every
 * load gives the same network. The first ones hold the roles (see the constants), the others are
 * members; the last two of each list left or were suspended.
 */
final class Cast
{
    public const string INTERNATIONAL_ADMIN = 'irene.santos@adess.demo';
    public const string INTERNATIONAL_COORDINATOR = 'ivan.keller@adess.demo';
    public const string SECOND_PLATFORM_ADMIN = 'adam.technique@adess.demo';

    /** Rank of the people who hold a role in each list. */
    public const int ADMIN = 0;
    public const int COORDINATOR = 1;
    public const int SECOND_COORDINATOR = 2;
    public const int PRESIDENT = 3;
    public const int TREASURER = 4;
    public const int SECRETARY = 5;
    private const int FIRST_MEMBER = 6;

    /** @var array<string, array{name: string, country: string, languages: non-empty-list<string>}> */
    public const array NEW_STRUCTURES = [
        'ADESS-SN' => ['name' => 'ADESS Sénégal', 'country' => 'SN', 'languages' => ['fr']],
        'ADESS-CM' => ['name' => 'ADESS Cameroun', 'country' => 'CM', 'languages' => ['fr', 'en']],
        'ADESS-CA' => ['name' => 'ADESS Canada', 'country' => 'CA', 'languages' => ['fr', 'en']],
        'ADESS-CH' => ['name' => 'ADESS Suisse', 'country' => 'CH', 'languages' => ['fr', 'de']],
    ];

    /** @var array<string, non-empty-list<string>> */
    private const array PEOPLE = [
        'ADESS-FR' => [
            'Hélène Garnier', 'Thomas Lemoine', 'Aïcha Benali', 'Philippe Carpentier', 'Nathalie Perrin', 'Julien Marchand',
            'Camille Roche', 'Karim Haddad', 'Sophie Blanchard', 'Antoine Guérin', 'Fatou Cissé', 'Lucas Fontaine',
            'Émilie Chevalier', 'Mehdi Zerrouki', 'Claire Dumas', 'Nicolas Barbier', 'Inès Moulin', 'David Renard',
            'Manon Lacroix', 'Olivier Tessier', 'Yasmine Khelifi', 'Pierre Vidal', 'Louise Picard', 'Samuel Colin',
            'Jeanne Aubert', 'Hugo Leclerc', 'Amandine Royer', 'Vincent Poirier', 'Sarah Benoît', 'Maxime Gaillard',
            'Lucie Brunet', 'Gaël Le Goff', 'Mariam Traoré', 'Baptiste Meunier', 'Élodie Caron', 'Romain Fabre',
            'Noémie Giraud', 'Alexandre Roussel', 'Pauline Leroux', 'Florian Besson',
        ],
        'ADESS-BE' => [
            'Koen Janssens', 'Valérie Dubois', 'Pieter Maes', 'Marie-Anne Claes', 'Luc Goossens', 'Els Willems',
            'Youssef Amrani', 'Charlotte Lejeune', 'Bram De Smet', 'Sarah Wouters', 'Olivier Hermans', 'Griet Mertens',
            'Jonas Verhaegen', 'Aurélie Simon', 'Tom Jacobs', 'Nora Bekkers',
        ],
        'ADESS-CI' => [
            'Aya Konan', 'Serge Yao', 'Mariame Bamba', 'Ernest Aka', 'Rosine Gnagne', 'Ibrahim Touré',
            'Adjoua Koffi', 'Franck Zadi', 'Salimata Ouattara', 'Didier Bléhiri', 'Affoué Brou', 'Moussa Coulibaly',
            'Clarisse Adou', 'Hervé Tanoh', 'Naminata Fofana', 'Désiré Aké',
        ],
        'ADESS-SN' => [
            'Awa Diop', 'Mamadou Ndiaye', 'Khady Sarr', 'Ousmane Fall', 'Coumba Gueye', 'Abdou Sow',
            'Ndèye Faye', 'Cheikh Mbaye', 'Astou Seck', 'Modou Thiam', 'Rokhaya Ba', 'Ibou Diagne',
            'Fatim Sy', 'Lamine Camara',
        ],
        'ADESS-CM' => [
            'Brigitte Ngono', 'Alain Tchoumi', 'Estelle Mballa', 'Joseph Essomba', 'Carine Fotso', 'Emmanuel Njoya',
            'Solange Atangana', 'Patrick Kamga', 'Grace Tabe', 'Blaise Owona', 'Linda Achu', 'Rodrigue Nkolo',
            'Mireille Eyenga', 'Arnaud Simo',
        ],
        'ADESS-CA' => [
            'Geneviève Tremblay', 'Marc-André Gagnon', 'Emily Clarke', 'Louis Bouchard', 'Isabelle Côté', 'Ryan Mitchell',
            'Catherine Pelletier', 'Jacob Morin', 'Megan Foster', 'Étienne Lavoie', 'Priya Sharma', 'Simon Gauthier',
            'Olivia Bergeron', 'Nathan Reid',
        ],
        'ADESS-CH' => [
            'Anne-Lise Favre', 'Lukas Meier', 'Céline Rochat', 'Beat Zimmermann', 'Sandrine Monnier', 'Reto Baumann',
            'Mélanie Jaquet', 'Andreas Frei', 'Laure Bonvin', 'Nils Huber', 'Corinne Pittet', 'Matthias Graf',
        ],
    ];

    /** Accounts without a membership, for the lists to review: name => status. */
    public const array OUTSIDERS = [
        'Zoé Lambert' => 'pending', 'Rayan Mansouri' => 'pending', 'Bénédicte Hubert' => 'pending', 'Tristan Olivier' => 'pending',
        'Kadiatou Barry' => 'pending', 'Joris Peeters' => 'pending', 'Agnès Noël' => 'pending', 'Malik Bensaïd' => 'pending',
        'Séverine Gautier' => 'pending', 'Yann Kerguelen' => 'pending', 'Compte Douteux' => 'rejected', 'Robot Publicitaire' => 'rejected',
        'Identité Incomplète' => 'rejected', 'Doublon Signalé' => 'rejected', 'Gilles Suspendu' => 'suspended', 'Rita Suspendue' => 'suspended',
        'Renaud Réintégré' => 'reinstated',
    ];

    /** Active accounts whose application is waiting or was rejected, by structure. */
    public const array APPLICANTS = [
        'ADESS-FR' => ['Laura Masson', 'Bastien Roy', 'Safia Rahmani', 'Corentin Prévost', 'Mathilde Joly', 'Omar Belkacem'],
        'ADESS-BE' => ['Anouk Lambrechts', 'Thibault Renson', 'Lotte Vermeulen'],
        'ADESS-CI' => ['Prisca Kouamé', 'Jean-Marc Dago', 'Awa Sanogo'],
        'ADESS-SN' => ['Pape Gning', 'Sokhna Diouf'],
        'ADESS-CM' => ['Yvan Mbarga', 'Nadège Tchinda'],
        'ADESS-CA' => ['Audrey Fortin', 'Kevin Walsh'],
        'ADESS-CH' => ['Fabienne Rey', 'Jan Keller'],
    ];

    /**
     * @return non-empty-list<string>
     */
    public static function codes(): array
    {
        return array_keys(self::PEOPLE);
    }

    /**
     * @return non-empty-list<string>
     */
    public static function names(string $code): array
    {
        return self::PEOPLE[$code] ?? throw new \LogicException('Unknown demo structure.');
    }

    public static function email(string $name): string
    {
        $ascii = transliterator_transliterate('Any-Latin; Latin-ASCII; Lower()', $name);
        $parts = explode(' ', false === $ascii ? strtolower($name) : $ascii, 2);

        return trim(implode('.', array_map(static fn (string $part): string => (string) preg_replace('/[^a-z0-9]+/', '-', $part), $parts)), '-').'@adess.demo';
    }

    public static function person(string $code, int $rank): string
    {
        return self::email(self::names($code)[$rank] ?? throw new \LogicException('Unknown demo person.'));
    }

    /**
     * Members without any role who stayed: those who take part in what the structure does.
     *
     * @return non-empty-list<string>
     */
    public static function members(string $code): array
    {
        $members = array_map(self::email(...), \array_slice(self::names($code), self::FIRST_MEMBER, -2));

        return [] === $members ? throw new \LogicException('A demo structure has members.') : $members;
    }

    /**
     * The members who had already joined on that day.
     *
     * @return non-empty-list<string>
     */
    public static function membersOn(string $code, int $day): array
    {
        $members = self::members($code);
        $present = \count(array_filter(array_keys($members), static fn (int $index): bool => self::joinedOn($code, $index + self::FIRST_MEMBER) < $day));

        return \array_slice($members, 0, max(3, $present));
    }

    /**
     * The network grows: the people with a role and the first members were there from the start, the
     * others joined one after the other.
     */
    public static function joinedOn(string $code, int $rank): int
    {
        $first = self::FIRST_MEMBER + 3;

        return $rank < $first ? -400 + $rank : -385 + intdiv(355 * ($rank - $first), max(1, \count(self::names($code)) - $first));
    }

    /**
     * An element of the list, turning around it.
     *
     * @template T
     *
     * @param non-empty-list<T> $list
     *
     * @return T
     */
    public static function pick(array $list, int $index): mixed
    {
        return $list[$index % \count($list)];
    }
}
