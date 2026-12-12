<?php

namespace App\Filament\Pages;

use App\Models\FooterSetting;
use App\Support\MediaStorage;
use App\Support\PartnerLogoOptimizer;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Pages\Page;
use Filament\Schemas\Schema;

class FooterSettings extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationLabel = 'Футер';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-photo';

    protected string $view = 'filament.pages.footer-settings';

    public ?array $data = [];

    protected function getHeaderActions(): array
    {
        return [
            Action::make('save')
                ->label('Зберегти')
                ->action('save')
                ->color('primary'),
        ];
    }

    public function mount(): void
    {
        $settings = FooterSetting::first();

        $this->form->fill([
            'partner_logos' => $settings?->partner_logos ?? [],
        ]);
    }

    public function form(Schema $form): Schema
    {
        return $form
            ->schema([
                FileUpload::make('partner_logos')
                    ->label('Логотипи партнерів або спонсорів')
                    ->image()
                    ->maxSize(5120)
                    ->rule('dimensions:max_width=2500,max_height=2500')
                    ->previewable(false)
                    ->multiple()
                    ->reorderable()
                    ->appendFiles()
                    ->maxFiles(5)
                    ->maxParallelUploads(1)
                    ->disk('public')
                    ->directory('footer-partners')
                    ->visibility('public')
                    ->fetchFileInformation(false)
                    ->getUploadedFileUsing(static function (FileUpload $component, string $file, string|array|null $storedFileNames): ?array {
                        return MediaStorage::uploadedFileDetails($file, $storedFileNames);
                    })
                    ->helperText('Необов’язково. До 5 логотипів. Файли завантажуються по одному, щоб не зависати на повільному інтернеті.'),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $settings = FooterSetting::first() ?? new FooterSetting;
        $previousLogos = MediaStorage::paths($settings->partner_logos);
        $partnerLogos = $this->form->getState()['partner_logos'] ?? [];

        foreach (array_diff(MediaStorage::paths($partnerLogos), $previousLogos) as $logo) {
            PartnerLogoOptimizer::optimize($logo);
        }

        $settings->partner_logos = $partnerLogos;
        $settings->save();

        $this->form->fill([
            'partner_logos' => $settings->partner_logos ?? [],
        ]);
    }
}
