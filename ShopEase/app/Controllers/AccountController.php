<?php

namespace App\Controllers;

use App\Models\AddressModel;
use App\Models\OrderModel;
use App\Models\UserModel;
use CodeIgniter\HTTP\RedirectResponse;

class AccountController extends BaseController
{
    public function profile(): string
    {
        $userId       = (int) session()->get('user_id');
        $userModel    = new UserModel();
        $addressModel = new AddressModel();
        $orderModel   = new OrderModel();

        $user = $userModel
            ->select('id_user, name, email, role, phone, address, created_at, updated_at')
            ->find($userId);

        $recentOrders = $orderModel
            ->where('id_user', $userId)
            ->orderBy('id_order', 'DESC')
            ->findAll(5);

        $data = array_merge(
            $this->baseViewData('Profil Akun - ShopEase', 'akun'),
            [
                'account'      => $user,
                'addresses'    => $addressModel->getByUser($userId),
                'recentOrders' => $recentOrders,
                'statusLabels' => OrderModel::ORDER_STATUS_LABELS,
            ]
        );

        return view('account/profile', $data);
    }

    public function storeAddress(): RedirectResponse
    {
        $userId = (int) session()->get('user_id');

        $rules = [
            'label'          => 'required|min_length[2]|max_length[50]',
            'recipient_name' => 'required|min_length[3]|max_length[100]',
            'phone'          => 'required|min_length[8]|max_length[25]',
            'address'        => 'required|min_length[10]|max_length[500]',
            'city'           => 'required|min_length[2]|max_length[80]',
            'province'       => 'required|min_length[2]|max_length[80]',
            'postal_code'    => 'required|min_length[4]|max_length[15]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->to(site_url('akun'))->withInput()
                ->with('error', implode(' ', $this->validator->getErrors()));
        }

        $addressModel = new AddressModel();
        $hasExisting  = $addressModel->where('id_user', $userId)->countAllResults() > 0;

        $addressId = (int) $addressModel->insert([
            'id_user'        => $userId,
            'label'          => trim((string) $this->request->getPost('label')),
            'recipient_name' => trim((string) $this->request->getPost('recipient_name')),
            'phone'          => trim((string) $this->request->getPost('phone')),
            'address'        => trim((string) $this->request->getPost('address')),
            'city'           => trim((string) $this->request->getPost('city')),
            'province'       => trim((string) $this->request->getPost('province')),
            'postal_code'    => trim((string) $this->request->getPost('postal_code')),
            'is_default'     => $hasExisting ? 0 : 1,
        ], true);

        if ($this->request->getPost('is_default') === '1') {
            $addressModel->setDefault($userId, $addressId);
        }

        return redirect()->to(site_url('akun'))
            ->with('success', 'Alamat pengiriman berhasil disimpan.');
    }

    public function setDefaultAddress(int $id): RedirectResponse
    {
        $userId       = (int) session()->get('user_id');
        $addressModel = new AddressModel();

        if ($addressModel->findForUser($id, $userId) === null) {
            return redirect()->to(site_url('akun'))->with('error', 'Alamat tidak ditemukan.');
        }

        $addressModel->setDefault($userId, $id);

        return redirect()->to(site_url('akun'))
            ->with('success', 'Alamat utama berhasil diperbarui.');
    }

    public function deleteAddress(int $id): RedirectResponse
    {
        $userId       = (int) session()->get('user_id');
        $addressModel = new AddressModel();

        if ($addressModel->findForUser($id, $userId) === null) {
            return redirect()->to(site_url('akun'))->with('error', 'Alamat tidak ditemukan.');
        }

        $addressModel->delete($id);

        return redirect()->to(site_url('akun'))
            ->with('success', 'Alamat pengiriman berhasil dihapus.');
    }
}
