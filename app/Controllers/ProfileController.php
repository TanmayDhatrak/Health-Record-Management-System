<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Config;
use App\Core\Controller;
use App\Core\Db;
use App\Core\Form;
use App\Core\HttpException;
use App\Core\View;

final class ProfileController extends Controller
{
    private const PHOTO_TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    private const PHOTO_BYTES = 2 * 1024 * 1024;

    private function fields(): array
    {
        return [
            'first_name' => ['label' => 'First name', 'required' => true, 'max' => 100],
            'last_name' => ['label' => 'Last name', 'required' => true, 'max' => 100],
            'email' => ['label' => 'Email', 'type' => 'email', 'required' => true, 'unique' => 'users.email'],
            'phone' => ['label' => 'Phone', 'type' => 'tel'],
        ];
    }

    public function show(array $values = [], array $errors = []): string
    {
        if ($errors) {
            http_response_code(422);
        }
        return View::render('profile/show', [
            'title' => 'My profile',
            'user' => Auth::user() + ['department' => Db::value('SELECT name FROM departments WHERE id = ?', [Auth::user()['department_id']])],
            'fields' => $this->fields(),
            'values' => $values ?: Auth::user(),
            'errors' => $errors,
        ]);
    }

    public function save(): string
    {
        [$data, $errors] = Form::validate($this->fields(), $_POST, Auth::id());
        if ($errors) {
            return $this->show($_POST, $errors);
        }
        Db::update('users', Auth::id(), $data);
        Audit::log('profile.update', Auth::id());
        return $this->redirect('profile', [], 'Profile updated.');
    }

    public function password(array $errors = []): string
    {
        $forced = (bool) Auth::user()['must_change_password'];
        return $this->form('Change password', [
            'current' => ['label' => 'Current password', 'type' => 'password', 'required' => true, 'wide' => true, 'autocomplete' => 'current-password'],
            'password' => ['label' => 'New password', 'type' => 'password', 'required' => true, 'help' => 'At least 10 characters.', 'autocomplete' => 'new-password'],
            'confirm' => ['label' => 'New password again', 'type' => 'password', 'required' => true, 'autocomplete' => 'new-password'],
        ], url('profile.password.save'), url($forced ? 'profile.password' : 'profile'), [], $errors, [
            'intro' => $forced ? 'Choose your own password before you continue.' : null,
        ]);
    }

    public function savePassword(): string
    {
        $get = static fn(string $k): string => is_string($_POST[$k] ?? null) ? $_POST[$k] : '';
        $user = Auth::user();
        $errors = [];
        if (!password_verify($get('current'), $user['password_hash'])) {
            $errors['current'] = 'This is not your current password.';
        }
        if (mb_strlen($get('password')) < 10) {
            $errors['password'] = 'Use at least 10 characters.';
        } elseif (strlen($get('password')) > 72) {
            $errors['password'] = 'Use at most 72 characters.'; // bcrypt ignores anything longer
        } elseif ($get('password') === $get('current')) {
            $errors['password'] = 'Choose a password you are not using now.';
        }
        if ($get('confirm') !== $get('password')) {
            $errors['confirm'] = 'The two new passwords do not match.';
        }
        if ($errors) {
            return $this->password($errors);
        }
        Db::update('users', Auth::id(), ['password_hash' => password_hash($get('password'), PASSWORD_DEFAULT), 'must_change_password' => 0]);
        Audit::log('password.change', Auth::id());
        Auth::signIn(Db::one('SELECT * FROM users WHERE id = ?', [Auth::id()]));
        return $this->redirect('dashboard', [], 'Password changed.');
    }

    public function savePhoto(): string
    {
        $file = $_FILES['photo'] ?? null;
        if (!is_array($file) || !is_string($file['tmp_name'] ?? null) || $file['error'] !== UPLOAD_ERR_OK || $file['size'] > self::PHOTO_BYTES) {
            return $this->redirect('profile', [], null, 'Choose an image up to 2 MB.');
        }
        // Trust the file's contents, never the name or type the browser sends.
        $type = (new \finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        if (!isset(self::PHOTO_TYPES[$type]) || !@getimagesize($file['tmp_name'])) {
            return $this->redirect('profile', [], null, 'Use a JPG, PNG or WebP image.');
        }
        $name = bin2hex(random_bytes(16)) . '.' . self::PHOTO_TYPES[$type];
        if (!move_uploaded_file($file['tmp_name'], Config::path("storage/uploads/$name"))) {
            throw new \RuntimeException('Could not store the uploaded photo.');
        }
        $old = Auth::user()['photo'];
        Db::update('users', Auth::id(), ['photo' => $name]);
        if ($old && is_file(Config::path("storage/uploads/$old"))) {
            unlink(Config::path("storage/uploads/$old"));
        }
        return $this->redirect('profile', [], 'Photo updated.');
    }

    public function avatar(): string
    {
        $photo = Auth::user()['photo'];
        $file = $photo ? Config::path("storage/uploads/$photo") : '';
        if (!$photo || !is_file($file)) {
            throw new HttpException(404, 'No photo.');
        }
        header('Content-Type: ' . array_search(pathinfo($photo, PATHINFO_EXTENSION), self::PHOTO_TYPES, true));
        return (string) file_get_contents($file);
    }
}
