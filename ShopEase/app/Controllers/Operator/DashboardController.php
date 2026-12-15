<?php

namespace App\Controllers\Operator;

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

        $roleCounts       = $userModel->countByRole();
        $productStats     = $productModel->getDashboardStats();
        $totalCategories  = $categoryModel->countAllResults();
        $orderStats       = $orderModel->getOrderStats();
        $lowStockProducts = $productModel->getInventoryAlerts();

        $fulfillmentQueue = $orderModel
            ->select('orders.*, users.name AS customer_name, shipments.shipment_status, shipments.courier, shipments.tracking_number')
            ->join('users', 'users.id_user = orders.id_user')
            ->join('shipments', 'shipments.id_order = orders.id_order', 'left')
            ->whereIn('orders.order_status', [OrderModel::STATUS_PROCESSING, OrderModel::STATUS_SHIPPED])
            ->orderBy('orders.id_order', 'ASC')
            ->findAll(8);

        $data = array_merge(
            $this->baseViewData('Dashboard Operator - ShopEase', 'operator'),
            [
                'roleCounts'       => $roleCounts,
                'totalProducts'    => $productStats['total_products'],
                'totalCategories'  => $totalCategories,
                'productStats'     => $productStats,
                'orderStats'       => $orderStats,
                'fulfillmentQueue' => $fulfillmentQueue,
                'statusLabels'     => OrderModel::ORDER_STATUS_LABELS,
                'shipmentLabels'   => OrderModel::SHIPMENT_STATUS_LABELS,
                'lowStockProducts' => $lowStockProducts,
                'lowStockLimit'    => ProductModel::LOW_STOCK_THRESHOLD,
            ]
        );

        return view('operator/dashboard', $data);
    }
}
