<?php

/**
 * Валидирует входные данные предмета перед созданием или обновлением.
 */

class ItemValidator 
{
    /**
     * Допустимые типы предметов.
     *
     * @var list<string>
     */
    private array $types = [
        'weapon',
        'armor',
        'artifact',
        'consumable_material'
    ];

    /**
     * Допустимые уровни редкости предметов.
     *
     * @var list<string>
     */
    private array $rarities = [
        'common',
        'rare',
        'epic',
        'mythic',
        'legendary'
    ];

    /**
     * Проверяет массив полей предмета и возвращает список ошибок.
     *
     * @param array<string, mixed> $data Сырые данные предмета (например, из запроса).
     * @return list<string> Список сообщений об ошибках валидации.
     */
    public function validate(array $data): array 
    {
        $errors = [];

        if(!isset($data['name']) ||
            !is_string($data['name']) ||
            mb_strlen(trim($data['name'])) < 2 ||
            mb_strlen(trim($data['name'])) > 100){
                $errors[] = 'Name must contain from 2 to 100 symbols.';
        }

        if (!isset($data['type']) || 
            !in_array($data['type'], $this->types, true)) {
            $errors[] = 'Выбран недопустимый тип предмета.';
        }

        $statBonus = filter_var($data['stat_bonus'] ?? null, FILTER_VALIDATE_INT);

        if ($statBonus === false || $statBonus === null || $statBonus < 0) {
            $errors[] = 'Bonus must be a positive integer.';
        }

        if (!isset($data['rarity']) || !in_array($data['rarity'], $this->rarities, true)) {
            $errors[] = 'Выбрана недопустимая редкость.';
        }

        if (!isset($data['description']) || !is_string($data['description']) || mb_strlen(trim($data['description'])) > 1000) {
            $errors[] = 'Description must be less than 1000 symbols.';
        }

        return $errors;
    }
}