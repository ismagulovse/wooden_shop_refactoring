<?php

require_once __DIR__ . '/../services/OrderPricing.php';
require_once __DIR__ . '/../services/CheckoutForm.php';
require_once __DIR__ . '/../services/Receipt.php';

class CheckoutController extends BaseController
{
    public function index(): void
    {
        require_auth();

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            verify_csrf();
            $_SESSION['checkout_form'] = array_filter($_POST, static fn($v) => is_string($v));
            unset($_SESSION['checkout_form']['_csrf']);
        }

        $cart = new Cart();
        $items = $cart->items((int) user_id());
        if (!$items) {
            flash('main', 'Корзина пуста.', 'error');
            redirect('/cart');
        }

        $user = (new User())->findById((int) user_id());
        $form = $_SESSION['checkout_form'] ?? [];
        try {
            $quote = (new \Wooden\OrderPricing())->calculate($items, $form);
        } catch (DomainException $e) {
            flash('main', $e->getMessage(), 'error');
            $quote = (new \Wooden\OrderPricing())->calculate($items, []);
        }
        $receipt = (new Receipt())->preview($form, $user);

        $this->render('checkout/index', [
            'title' => 'Оформление заказа',
            'items' => $items,
            'total' => $quote['total'] / 100,
            'quote' => $quote,
            'form' => $form,
            'user' => $user,
            ...$receipt,
            'breadcrumbs' => [
                ['title' => 'Главная', 'url' => '/'],
                ['title' => 'Корзина', 'url' => '/cart'],
                ['title' => 'Оформление', 'url' => '/checkout'],
            ],
        ]);
    }

    public function place(): void
    {
        verify_csrf();
        require_auth();

        $_SESSION['checkout_form'] = array_filter($_POST, static fn($v) => is_string($v));
        unset($_SESSION['checkout_form']['_csrf']);
        $form = new CheckoutForm();
        $payload = $form->data($_SESSION['checkout_form']);
        $errors = $form->errors($payload);

        if ($errors) {
            flash('main', implode(' ', $errors), 'error');
            redirect('/checkout');
        }

        $cart = new Cart();
        $items = $cart->items((int) user_id());
        if (!$items) {
            flash('main', 'Корзина пуста.', 'error');
            redirect('/cart');
        }

        $orderModel = new Order();

        try {
            $orderId = $orderModel->createFromCart((int) user_id(), $payload, $_POST);
            unset($_SESSION['checkout_form']);
            flash('main', 'Заказ успешно оформлен.');
            redirect('/checkout/success/' . $orderId);
        } catch (DomainException $e) {
            flash('main', $e->getMessage(), 'error');
            redirect('/checkout');
        } catch (Throwable $e) {
            error_log($e->getMessage());
            flash('main', 'Не удалось оформить заказ. Проверьте наличие товаров и применение миграции услуг.', 'error');
            redirect('/checkout');
        }
    }

    public function success(int $id): void
    {
        require_auth();

        $order = (new OrderReader())->find($id);
        if (!$order || (int) $order['user_id'] !== (int) user_id()) {
            http_response_code(404);
            (new ErrorController())->notFound();
            return;
        }

        $receipt = (new Receipt())->order($order);

        $this->render('checkout/success', [
            'title' => 'Чек заказа #' . $id,
            'order' => $order,
            ...$receipt,
        ]);
    }
}
