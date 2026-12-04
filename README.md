# WoodenShop

Учебный интернет-магазин деревянной мебели. Покупатель может просматривать каталог, добавлять товары в избранное и корзину, оформлять заказы и управлять профилем. В административной части можно работать с товарами, категориями, заказами и пользователями. Репозиторий используется для лабораторной работы по рефакторингу проекта.

## Стек

- **Серверная часть:** PHP, собственные маршрутизатор и MVC-структура.
- **База данных:** MySQL, доступ через PDO.
- **Интерфейс:** HTML, CSS и JavaScript без фронтенд-фреймворка.
- **Локальная разработка:** OSPanel.

## Недостатки и исправления в лабораторной работе

В таблице перечислены все Issue. Состояние исправления относится к коду в `main`, а не к открытому или закрытому статусу Issue на GitHub.

| № issue | Недостаток | Состояние исправления | Что изменилось |
| --- | --- | --- | --- |
| [1](https://github.com/ismagulovse/wooden_shop_refactoring/issues/1) | [Плохие комментарии](https://github.com/ismagulovse/wooden_shop_refactoring/issues/1) | Исправлено в `main` | Исправлены пять комментариев в расчётах услуг. |
| [5](https://github.com/ismagulovse/wooden_shop_refactoring/issues/5) | [Повторяющийся код](https://github.com/ismagulovse/wooden_shop_refactoring/issues/5) | Частично исправлено в `main` | Объединены запись пользователя в сессию, SQL-фрагменты товаров и правило отмены заказа. Вынесены даты, заказчик и поставщик чеков; блоки услуг и итогов пока раздельны. |
| [6](https://github.com/ismagulovse/wooden_shop_refactoring/issues/6) | [Магические константы](https://github.com/ismagulovse/wooden_shop_refactoring/issues/6) | Исправлено в `main` | Числа в расчётах доставки, скидки, гарантии и вывоза заменены именованными константами. |
| [7](https://github.com/ismagulovse/wooden_shop_refactoring/issues/7) | [Группы данных](https://github.com/ismagulovse/wooden_shop_refactoring/issues/7) | Исправление не внесено в `main` | — |
| [8](https://github.com/ismagulovse/wooden_shop_refactoring/issues/8) | [Одержимость элементарными типами](https://github.com/ismagulovse/wooden_shop_refactoring/issues/8) | Исправление не внесено в `main` | — |
| [9](https://github.com/ismagulovse/wooden_shop_refactoring/issues/9) | [Расходящиеся модификации](https://github.com/ismagulovse/wooden_shop_refactoring/issues/9) | Исправление не внесено в `main` | — |
| [10](https://github.com/ismagulovse/wooden_shop_refactoring/issues/10) | [Некорректные наименования](https://github.com/ismagulovse/wooden_shop_refactoring/issues/10) | Исправлено в `main` | Уточнены названия четырёх методов и одного класса, обновлены их вызовы и маршрут. |
| [11](https://github.com/ismagulovse/wooden_shop_refactoring/issues/11) | [Временное поле](https://github.com/ismagulovse/wooden_shop_refactoring/issues/11) | Исправлено в `main` | Шесть временных полей в расчётах услуг заменены локальными переменными и параметрами методов. |
| [12](https://github.com/ismagulovse/wooden_shop_refactoring/issues/12) | [Теоретическая общность](https://github.com/ismagulovse/wooden_shop_refactoring/issues/12) | Исправление не внесено в `main` | — |
| [13](https://github.com/ismagulovse/wooden_shop_refactoring/issues/13) | [Стрельба дробью](https://github.com/ismagulovse/wooden_shop_refactoring/issues/13) | Исправление не внесено в `main` | — |
| [14](https://github.com/ismagulovse/wooden_shop_refactoring/issues/14) | [Длинный метод](https://github.com/ismagulovse/wooden_shop_refactoring/issues/14) | Исправлено в `main` | Выделены отдельные этапы регистрации, оформления заказа, расчёта стоимости и выборки каталога. |
| [15](https://github.com/ismagulovse/wooden_shop_refactoring/issues/15) | [Отказ от наследства](https://github.com/ismagulovse/wooden_shop_refactoring/issues/15) | Исправление не внесено в `main` | — |

## Структура проекта

Основная логика магазина находится в папках `controllers/`, `models/` и `views/`; маршруты — в `routes/`, расчёт стоимости заказа и дополнительных услуг — в `services/`, административная часть — в `admin/`. Исходная схема базы данных находится в `database.sql`, а изменения схемы — в `migrations/`.

Соответствие названий в диаграмме и классах кода приведено в [документации к UML](docs/uml/README.md).
