<?php

namespace App\Console\Commands;

use App\Models\Admin\Permission;
use App\Models\Admin\Role;
use App\Models\Admin\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class CreateGlobalAdmin extends Command
{
    protected $signature = 'admin:create';

    protected $description = 'Создание глобального администратора со всеми ролями и разрешениями';

    public function handle(): int
    {
        $this->info('============================================');
        $this->info('       СОЗДАНИЕ ГЛОБАЛЬНОГО АДМИНИСТРАТОРА');
        $this->info('============================================');

        $name = $this->ask('Имя администратора', 'Главный администратор');
        $email = mb_strtolower(trim($this->ask('Email администратора')));

        try {
            Validator::make(
                ['name' => $name, 'email' => $email],
                [
                    'name' => ['required', 'string', 'max:255'],
                    'email' => ['required', 'email', 'max:255'],
                ]
            )->validate();
        } catch (ValidationException $e) {
            foreach ($e->errors() as $errors) {
                foreach ($errors as $error) {
                    $this->error($error);
                }
            }

            return self::FAILURE;
        }

        $password = $this->secret('Пароль администратора (минимум 12 символов)');
        $passwordConfirmation = $this->secret('Повторите пароль');

        if (!$password || strlen($password) < 12) {
            $this->error('Пароль должен содержать минимум 12 символов.');
            return self::FAILURE;
        }

        if ($password !== $passwordConfirmation) {
            $this->error('Пароли не совпадают.');
            return self::FAILURE;
        }

        $existingAdmin = User::where('email', $email)->first();

        if ($existingAdmin && !$this->confirm(
                'Пользователь уже существует. Обновить его данные и права?',
                false
            )) {
            $this->warn('Операция отменена.');
            return self::SUCCESS;
        }

        try {
            DB::transaction(function () use ($name, $email, $password, $existingAdmin) {

                // 1. Получаем все глобальные разрешения
                $permissions = Permission::pluck('id');

                if ($permissions->isEmpty()) {
                    throw new \RuntimeException(
                        'Глобальные разрешения не найдены. Сначала запустите RoleAndPermissionSeeder.'
                    );
                }

                // 2. Создаем или находим роль администратора
                $adminRoleConfig = config('permissions.roles.admin', []);

                $adminRole = Role::firstOrCreate(
                    ['name' => 'admin'],
                    [
                        'label' => $adminRoleConfig['label'] ?? 'Администратор',
                    ]
                );

                // 3. Назначаем роли admin все глобальные разрешения
                $adminRole->permissions()->sync($permissions);

                // 4. Создаем или обновляем пользователя
                $admin = $existingAdmin ?? new User();

                $admin->name = $name;
                $admin->email = $email;

                // Передаем обычный пароль:
                // его автоматически хеширует Attribute-мутатор модели User.
                $admin->password = $password;

                $admin->save();

                // 5. Получаем все существующие глобальные роли
                $allRoleIds = Role::pluck('id');

                // Убеждаемся, что роль admin включена
                $allRoleIds->push($adminRole->id);

                // 6. Назначаем пользователю все глобальные роли
                $admin->roles()->sync($allRoleIds->unique()->values()->all());
            });

        } catch (\Throwable $e) {
            $this->error('Ошибка создания администратора: ' . $e->getMessage());

            return self::FAILURE;
        }

        $this->newLine();
        $this->info('============================================');
        $this->info('     ГЛОБАЛЬНЫЙ АДМИНИСТРАТОР СОЗДАН');
        $this->info('============================================');

        $this->table(
            ['Параметр', 'Значение'],
            [
                ['Имя', $name],
                ['Email', $email],
                ['Роли', Role::count()],
                ['Разрешения', Permission::count()],
                ['Guard', 'web'],
            ]
        );

        $this->warn('Вход в систему: /admin-panel/login');
        $this->warn('Не передавайте пароль третьим лицам.');

        return self::SUCCESS;
    }
}
