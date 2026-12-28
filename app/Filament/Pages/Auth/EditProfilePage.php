<?php

namespace App\Filament\Pages\Auth;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Pages\Auth\EditProfile;

class EditProfilePage extends EditProfile
{
    public function form(Form $form): Form
    {
        return $form->schema(array(
            Forms\Components\Section::make('Фото профиля (Аватар)')->schema(array(
                Forms\Components\FileUpload::make('avatar_url')
                    ->label('Загрузить фото сотрудника')
                    ->image()
                    ->avatar()
                    ->imageEditor()
                    ->disk('public')
                    ->directory('avatars')
                    ->maxSize(4096)
                    ->helperText('Поддерживаются JPG, PNG, WebP до 4 МБ. Фото сразу появится в шапке и в чатах.'),
            )),

            Forms\Components\Section::make('Личные и рабочие данные')->schema(array(
                $this->getNameFormComponent()
                    ->label('ФИО сотрудника'),

                Forms\Components\TextInput::make('position')
                    ->label('Должность')
                    ->placeholder('Например: Инженер по тахографии / Диспетчер'),

                Forms\Components\TextInput::make('phone')
                    ->label('Рабочий телефон')
                    ->tel()
                    ->placeholder('+7 (___) ___-__-__'),

                Forms\Components\TextInput::make('telegram')
                    ->label('Telegram (@username)')
                    ->placeholder('@username'),

                $this->getEmailFormComponent()
                    ->label('Email (Логин для входа)'),
            ))->columns(2),

            Forms\Components\Section::make('Безопасность и смена пароля')->schema(array(
                $this->getPasswordFormComponent()
                    ->label('Новый пароль'),
                $this->getPasswordConfirmationFormComponent()
                    ->label('Подтверждение нового пароля'),
            ))->columns(2),
        ));
    }
}