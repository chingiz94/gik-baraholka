<?php

return [
    'required' => 'Заполните поле «:attribute».',
    'string' => 'Поле «:attribute» должно содержать текст.',
    'integer' => 'Поле «:attribute» должно быть целым числом.',
    'numeric' => 'Поле «:attribute» должно быть числом.',
    'decimal' => 'У поля «:attribute» должно быть не больше двух знаков после запятой.',
    'array' => 'Поле «:attribute» должно содержать список.',
    'boolean' => 'Некорректное значение поля «:attribute».',
    'in' => 'Недопустимое значение поля «:attribute».',
    'enum' => 'Недопустимое значение поля «:attribute».',
    'date_format' => 'Укажите дату в формате ГГГГ-ММ-ДД.',
    'after_or_equal' => 'Дата в поле «:attribute» должна быть не раньше :date.',
    'before' => 'Дата в поле «:attribute» должна быть раньше :date.',
    'gte' => ['numeric' => 'Значение поля «:attribute» должно быть не меньше :value.'],
    'min' => ['string' => 'В поле «:attribute» должно быть не меньше :min символов.', 'numeric' => 'Поле «:attribute» должно быть не меньше :min.'],
    'max' => ['string' => 'В поле «:attribute» допустимо до :max символов.', 'numeric' => 'Поле «:attribute» должно быть не больше :max.', 'array' => 'Допустимо до :max значений.'],
];
