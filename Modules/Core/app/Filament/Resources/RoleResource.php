<?php

namespace Modules\Core\Filament\Resources;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Modules\Core\Filament\Resources\RoleResource\Pages;
use Spatie\Permission\Models\Role;

class RoleResource extends Resource
{
    protected static ?string $model = Role::class;
    protected static ?string $navigationIcon = 'heroicon-o-shield-check';
    protected static ?string $navigationGroup = 'Администрирование';
    protected static bool $shouldRegisterNavigation = false;
    protected static ?string $navigationLabel = 'Роли';
    protected static ?string $modelLabel = 'роль';
    protected static ?string $pluralModelLabel = 'Роли и права доступа';

    public static function entitiesList(): array
    {
        return array(
            'companies' => 'Контрагенты',
            'glonasssoft_clients' => 'Контрагенты ГЛОНАССSoft',
            'vehicles' => 'Транспортные средства',
            'orders' => 'Заявки / Наряд-заказы',
            'invoices' => 'Счета на оплату',
            'glonasssoft_subscriptions' => 'Учёт абонплаты ГЛОНАССSoft',
            'products' => 'Номенклатура склада',
            'product_serials' => 'Серийные номера и СКЗИ',
            'contracts' => 'Договоры',
            'documents' => 'Документы',
            'chats' => 'Чаты и мессенджеры',
        );
    }

    public static function fullAdminDefaults(): array
    {
        $sys = array(
            'export' => 'да',
            'mention' => 'все',
            'assignment' => 'все',
            'portal' => 'да',
            'group_email' => 'да',
            'user_calendar' => 'все',
            'mass_update' => 'да',
            'follower_management' => 'все',
            'message' => 'все',
            'audit' => 'да',
            'view_users' => 'все',
            'confidential_data' => 'да',
        );

        $matrix = array();
        foreach (array_keys(self::entitiesList()) as $code) {
            $matrix[$code] = array(
                'access' => 'включено',
                'create' => 'да',
                'read' => 'все',
                'edit' => 'все',
                'delete' => 'все',
                'stream' => 'все',
            );
        }

        return array('system_permissions' => $sys, 'entity_matrix' => $matrix);
    }

    public static function form(Form $form): Form
    {
        $yesNo = array('не установлено' => 'не установлено', 'да' => 'да', 'нет' => 'нет');
        $scopeOpts = array('не установлено' => 'не установлено', 'все' => 'все', 'группа' => 'группа', 'свои' => 'свои', 'нет' => 'нет');
        $accessOpts = array('не установлено' => 'не установлено', 'включено' => 'включено', 'выключено' => 'выключено');

        $entityRows = array();
        foreach (self::entitiesList() as $code => $title) {
            $entityRows[] = Forms\Components\Fieldset::make($title)->schema(array(
                Forms\Components\Select::make("entity_matrix.{$code}.access")
                    ->label('Доступ')
                    ->options($accessOpts)
                    ->default('не установлено'),
                Forms\Components\Select::make("entity_matrix.{$code}.create")
                    ->label('Создать')
                    ->options($yesNo)
                    ->default('не установлено'),
                Forms\Components\Select::make("entity_matrix.{$code}.read")
                    ->label('Чтение')
                    ->options($scopeOpts)
                    ->default('не установлено'),
                Forms\Components\Select::make("entity_matrix.{$code}.edit")
                    ->label('Редактирование')
                    ->options($scopeOpts)
                    ->default('не установлено'),
                Forms\Components\Select::make("entity_matrix.{$code}.delete")
                    ->label('Удаление')
                    ->options($scopeOpts)
                    ->default('не установлено'),
                Forms\Components\Select::make("entity_matrix.{$code}.stream")
                    ->label('Лента')
                    ->options($scopeOpts)
                    ->default('не установлено'),
            ))->columns(6);
        }

        return $form->schema(array(
            Forms\Components\Section::make('Основные параметры роли')->schema(array(
                Forms\Components\TextInput::make('name')
                    ->label('Название роли')
                    ->required()
                    ->maxLength(255),

                Forms\Components\Hidden::make('guard_name')
                    ->default('web'),
            )),

            Forms\Components\Section::make('Системные разрешения')->schema(array(
                Forms\Components\Select::make('system_permissions.export')->label('Разрешение на экспорт')->options($yesNo)->default('не установлено'),
                Forms\Components\Select::make('system_permissions.mention')->label('Упоминания (@Mention)')->options($scopeOpts)->default('не установлено'),
                Forms\Components\Select::make('system_permissions.assignment')->label('Разрешение для назначения')->options($scopeOpts)->default('не установлено'),
                Forms\Components\Select::make('system_permissions.portal')->label('Разрешение портала')->options($yesNo)->default('не установлено'),
                Forms\Components\Select::make('system_permissions.group_email')->label('Учётная запись эл. почты группы')->options($yesNo)->default('не установлено'),
                Forms\Components\Select::make('system_permissions.user_calendar')->label('Календарь пользователей')->options($scopeOpts)->default('не установлено'),
                Forms\Components\Select::make('system_permissions.mass_update')->label('Массовое обновление')->options($yesNo)->default('не установлено'),
                Forms\Components\Select::make('system_permissions.follower_management')->label('Управление подписчиками')->options($scopeOpts)->default('не установлено'),
                Forms\Components\Select::make('system_permissions.message')->label('Отправка сообщений')->options($scopeOpts)->default('не установлено'),
                Forms\Components\Select::make('system_permissions.audit')->label('Журнал аудита (Audit)')->options($yesNo)->default('не установлено'),
                Forms\Components\Select::make('system_permissions.view_users')->label('Разрешение видеть пользователей')->options($scopeOpts)->default('не установлено'),
                Forms\Components\Select::make('system_permissions.confidential_data')->label('Конфиденциальные данные')->options($yesNo)->default('не установлено'),
            ))->columns(3),

            Forms\Components\Section::make('Область видимости и права по разделам CRM')
                ->schema($entityRows),
        ));
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns(array(
                Tables\Columns\TextColumn::make('name')
                    ->label('Название')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('users_count')
                    ->counts('users')
                    ->label('Пользователей')
                    ->badge()
                    ->color('info'),

                Tables\Columns\TextColumn::make('updated_at')
                    ->label('Обновлена')
                    ->dateTime('d.m.Y H:i')
                    ->sortable(),
            ))
            ->actions(array(
                Tables\Actions\EditAction::make()->label('Настроить права'),
                Tables\Actions\DeleteAction::make()
                    ->visible(fn (Role $record) => ! in_array($record->name, array('super_admin', 'Администратор'), true)),
            ));
    }

    public static function getPages(): array
    {
        return array(
            'index' => Pages\ListRoles::route('/'),
            'create' => Pages\CreateRole::route('/create'),
            'edit' => Pages\EditRole::route('/{record}/edit'),
        );
    }
}