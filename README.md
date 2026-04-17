# Тестовое задание: проектирование модуля оформления заказа

## 1. Границы решения

В рамках данного решения проектируется не весь интернет-магазин, а только модуль оформления заказа.

Предполагается, что:
- пользователь уже существует в системе;
- товары уже существуют в каталоге;
- модуль регистрации, авторизации и полный каталог товаров не входят в область данного задания.

Решение покрывает:
- хранение заказа;
- хранение товаров внутри заказа;
- хранение данных доставки;
- хранение данных оплаты;
- базовую логику оформления заказа.

---

## 2. Основные сущности

### 2.1. `users`
Существующая сущность пользователя.

### 2.2. `products`
Существующая сущность товара.

### 2.3. `orders`
Основная сущность заказа. Содержит:
- пользователя;
- контактные данные;
- статус;
- итоговую сумму.

### 2.4. `order_items`
Позиции заказа. Каждая запись — отдельный товар в составе заказа.

### 2.5. `order_deliveries`
Данные доставки.
Поддерживаются 2 типа:
- `pickup`
- `address`

### 2.6. `order_payments`
Данные оплаты.
Поддерживаются 2 типа:
- `card`
- `credit`

---

## 3. Связи между сущностями

- Один `user` может иметь много `orders`
- Один `order` имеет много `order_items`
- Один `order` имеет одну запись в `order_deliveries`
- Один `order` имеет одну запись в `order_payments`

---

## 4. Структура таблиц

### Таблица `orders`
- `id`
- `user_id`
- `phone`
- `email`
- `status`
- `total_amount`
- `created_at`
- `updated_at`

### Таблица `order_items`
- `id`
- `order_id`
- `product_id`
- `product_name`
- `price`
- `quantity`
- `line_total`
- `created_at`
- `updated_at`

### Таблица `order_deliveries`
- `id`
- `order_id`
- `delivery_type`
- `pickup_point_id` nullable
- `city` nullable
- `street` nullable
- `house` nullable
- `apartment` nullable
- `created_at`
- `updated_at`

### Таблица `order_payments`
- `id`
- `order_id`
- `payment_type`
- `credit_provider` nullable
- `credit_term_months` nullable
- `status`
- `created_at`
- `updated_at`

---

## 5. Почему структура сделана именно так

### 5.1. Разделение ответственности
Заказ, состав заказа, доставка и оплата вынесены в отдельные сущности, потому что это разные части логики.

### 5.2. Готовность к расширению
Такую структуру проще расширять:
- можно добавить новый тип доставки;
- можно добавить новый тип оплаты;
- можно развивать статусы оплаты и доставки отдельно.

### 5.3. Историчность данных
В `order_items` сохраняются `product_name` и `price` на момент заказа. Это нужно для того, чтобы изменения в карточке товара в будущем не искажали уже созданный заказ.

Контактные данные (`phone`, `email`) также сохраняются в заказе на момент оформления.

---

## 6. Базовая логика оформления заказа

### Шаг 1. Получение запроса
Клиент отправляет:
- `user_id`
- `phone`
- `email`
- список товаров
- данные доставки
- данные оплаты

### Шаг 2. Валидация
Проверяется:
- существует ли пользователь;
- корректен ли email;
- не пустой ли список товаров;
- существует ли каждый товар;
- количество товара больше нуля;
- корректны ли данные доставки;
- корректны ли данные оплаты.

### Шаг 3. Загрузка данных товаров
По переданным `product_id` система получает актуальные данные товаров из каталога:
- название;
- цену.

### Шаг 4. Расчет сумм
Для каждой позиции рассчитывается `line_total = price * quantity`.
После этого рассчитывается `total_amount` заказа.

### Шаг 5. Сохранение в транзакции
Все данные сохраняются в одной транзакции:
1. создается `orders`;
2. создаются `order_items`;
3. создается `order_deliveries`;
4. создается `order_payments`.

Если на любом этапе возникает ошибка — транзакция откатывается.

---

## 7. Проверки бизнес-логики

### 7.1. Проверки доставки
#### Если `delivery.type = pickup`
- обязателен `pickup_point_id`

#### Если `delivery.type = address`
- обязателен `city`
- обязателен `street`
- обязателен `house`
- `apartment` может быть пустым

### 7.2. Проверки оплаты
#### Если `payment.type = card`
- дополнительных полей не требуется

#### Если `payment.type = credit`
- обязателен `credit_provider`
- обязателен `credit_term_months`
- срок кредита должен быть больше 0

---

## 8. Декомпозиция по зонам ответственности

### `OrderController`
Точка входа. Принимает запрос и передает его в бизнес-логику.

### `StoreOrderRequest`
Отвечает за валидацию входных данных.

### `OrderService`
Главный orchestration-слой. Управляет сценарием создания заказа и транзакцией.

### `DeliveryService`
Отвечает за подготовку и сохранение данных доставки.

### `PaymentService`
Отвечает за подготовку и сохранение данных оплаты.

### `Order`, `OrderItem`, `OrderDelivery`, `OrderPayment`
Сущности хранения данных.

---

## 9. ER-диаграмма

```text
users
-----
id PK

products
--------
id PK
name
price

orders
------
id PK
user_id FK -> users.id
phone
email
status
total_amount

order_items
-----------
id PK
order_id FK -> orders.id
product_id FK -> products.id
product_name
price
quantity
line_total

order_deliveries
----------------
id PK
order_id FK -> orders.id UNIQUE
delivery_type
pickup_point_id
city
street
house
apartment

order_payments
--------------
id PK
order_id FK -> orders.id UNIQUE
payment_type
credit_provider
credit_term_months
status
```

---

## 10. Sequence Diagram

```text
Client
  -> OrderController: create order request
OrderController
  -> StoreOrderRequest: validate request
StoreOrderRequest
  -> OrderService: validated data
OrderService
  -> Product source: load products
Product source
  -> OrderService: products with prices
OrderService
  -> DB: begin transaction
OrderService
  -> Order: create
OrderService
  -> OrderItem: create many
OrderService
  -> DeliveryService: create delivery
OrderService
  -> PaymentService: create payment
OrderService
  -> DB: commit
OrderService
  -> OrderController: order created
OrderController
  -> Client: success response
```

---

## 11. Возможности расширения

Решение допускает дальнейшее развитие:
- добавление промокодов;
- добавление скидок;
- добавление новых типов оплаты;
- добавление новых типов доставки;
- выделение отдельных статусов доставки;
- ведение истории смены статусов заказа;
- резервирование остатков товара.

---

## 12. Краткий вывод

В решении заказ, состав заказа, доставка и оплата разделены на отдельные сущности. Это делает структуру понятной, расширяемой и удобной для поддержки. Все связанные данные сохраняются в рамках одной транзакции, что защищает систему от частично созданных заказов.
