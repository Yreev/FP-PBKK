<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\CategoryModel;
use App\Models\OrderModel;
use App\Models\ProductModel;
use App\Models\UserModel;

class DashboardController extends BaseController
{
    public function index(): string
    {
        $userModel     = new UserModel();
        $productModel  = new ProductModel();
        $categoryModel = new CategoryModel();
        $orderModel    = new OrderModel();

        $roleCounts      = $userModel->countByRole();
        $productStats    = $productModel->getDashboardStats();
        $totalCategories = $categoryModel->countAllResults();
        $orderStats      = $orderModel->getOrderStats();

        $recentOrders = $orderModel
            ->select('orders.*, users.name AS customer_name, payments.payment_status')
            ->join('users', 'users.id_user = orders.id_user')
            ->join('payments', 'payments.id_order = orders.id_order', 'left')
            ->orderBy('orders.id_order', 'DESC')
            ->findAll(6);

        $users = $userModel
            ->select('id_user, name, email, role, phone, address, created_at')
            ->orderBy('id_user', 'DESC')
            ->findAll();

        $data = array_merge(
            $this->baseViewData('Dashboard Admin - ShopEase', 'admin'),
            [
                'roleCounts'      => $roleCounts,
                'users'           => $users,
                'totalProducts'   => $productStats['total_products'],
                'totalCategories' => $totalCategories,
                'productStats'    => $productStats,
                'orderStats'      => $orderStats,
                'recentOrders'    => $recentOrders,
                'statusLabels'    => OrderModel::ORDER_STATUS_LABELS,
                'paymentLabels'   => OrderModel::PAYMENT_STATUS_LABELS,
                'inventoryAlerts' => $productModel->getInventoryAlerts(),
            ]
        );

        return view('admin/dashboard', $data);
    }
}
