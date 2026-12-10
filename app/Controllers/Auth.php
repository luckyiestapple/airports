<?php

namespace App\Controllers;

class Auth extends BaseController
{
    public function index(): string
    {
        return view('auth/login', [
            'error' => session()->getFlashdata('authError'),
            'passwordConfigured' => strlen((string) env('APP_ADMIN_PASSWORD', '')) >= 16,
        ]);
    }

    public function login()
    {
        $expected = (string) env('APP_ADMIN_PASSWORD', '');
        $provided = $this->request->getPost('password');
        $provided = is_string($provided) ? $provided : '';

        if (strlen($expected) < 16) {
            session()->setFlashdata('authError', 'APP_ADMIN_PASSWORD belum dikonfigurasi dengan aman di server.');
            return redirect()->to('/login');
        }

        if (! hash_equals($expected, $provided)) {
            session()->setFlashdata('authError', 'Kata sandi operator tidak valid.');
            return redirect()->to('/login');
        }

        session()->regenerate(true);
        session()->set('operator_authenticated', true);

        return redirect()->to('/');
    }

    public function logout()
    {
        session()->destroy();

        return redirect()->to('/login');
    }
}