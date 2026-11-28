<?php

namespace App\Controllers\Web;

use App\Libraries\SessionService;

class UserController extends BaseWebController
{
    public function index()
    {
        $redirect = $this->requireAuth();
        if ($redirect) return $redirect;
        $r = $this->requireRole('Administrador General');
        if ($r) return $r;

        $users = $this->userModel->getWithRole();
        $roles = model('App\Models\RoleModel')->findAll();
        return $this->render('users/index', compact('users', 'roles'), 'Usuarios');
    }

    public function save()
    {
        $redirect = $this->requireAuth();
        if ($redirect) return $redirect;
        $redirect = $this->requireRole('Administrador General');
        if ($redirect) return $redirect;

        $id = (int)$this->request->getPost('id');
        $cedula = trim((string)$this->request->getPost('cedula'));

        $data = [
            'username' => trim((string)$this->request->getPost('username')),
            'email' => trim((string)$this->request->getPost('email')),
            'first_name' => trim((string)$this->request->getPost('first_name')),
            'last_name' => trim((string)$this->request->getPost('last_name')),
            'cedula' => $cedula !== '' ? $cedula : null,
            'phone' => trim((string)$this->request->getPost('phone')),
            'role_id' => (int)$this->request->getPost('role_id'),
            'is_active' => (int)($this->request->getPost('is_active') ?? 1),
        ];

        if ($data['username'] === '' || $data['email'] === '' || $data['first_name'] === ''
            || $data['last_name'] === '' || $data['role_id'] <= 0) {
            return redirect()->back()->with('error', 'Complete usuario, email, nombres, apellidos y rol.')->withInput();
        }

        $password = (string)$this->request->getPost('password');
        if ($password !== '') {
            $data['password'] = password_hash($password, PASSWORD_BCRYPT);
        }

        if ($id) {
            // El placeholder {id} de is_unique se llena desde los datos de validación.
            $data['id'] = $id;
            if (!isset($data['password'])) {
                unset($data['password']);
            }

            if (!$this->userModel->update($id, $data)) {
                $errors = $this->userModel->errors();
                $message = $errors ? implode(' ', $errors) : 'No se pudo actualizar el usuario.';
                return redirect()->back()->with('error', $message)->withInput();
            }

            $this->logAudit('update_user', 'users', $id);
            return redirect()->to(base_url('users'))->with('success', 'Usuario actualizado');
        }

        if ($password === '') {
            return redirect()->back()->with('error', 'La contraseña es obligatoria para un usuario nuevo.')->withInput();
        }

        $data['password'] = password_hash($password, PASSWORD_BCRYPT);
        $newId = $this->userModel->insert($data);
        if (!$newId) {
            $errors = $this->userModel->errors();
            $message = $errors ? implode(' ', $errors) : 'No se pudo crear el usuario.';
            return redirect()->back()->with('error', $message)->withInput();
        }

        $this->logAudit('create_user', 'users', $newId);
        return redirect()->to(base_url('users'))->with('success', 'Usuario creado');
    }

    public function delete($id)
    {
        $redirect = $this->requireAuth();
        if ($redirect) return $redirect;
        $redirect = $this->requireRole('Administrador General');
        if ($redirect) return $redirect;

        $id = (int)$id;
        if ($id === (int)session()->get('user_id')) {
            return redirect()->to(base_url('users'))->with('error', 'No puede eliminar su propio usuario.');
        }

        $user = $this->userModel->find($id);
        if (!$user) {
            return redirect()->to(base_url('users'))->with('error', 'El usuario no existe.');
        }

        if (!$this->userModel->softDeleteAndRelease($id)) {
            return redirect()->to(base_url('users'))->with('error', 'No se pudo eliminar el usuario.');
        }

        (new SessionService())->revokeAllForUser($id, (int)session()->get('user_id'), 'user_deleted');
        $this->logAudit('delete_user', 'users', $id);
        return redirect()->to(base_url('users'))->with('success', 'Usuario eliminado');
    }
}
