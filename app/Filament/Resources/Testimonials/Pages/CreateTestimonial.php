<?php

namespace App\Filament\Resources\Testimonials\Pages;

use App\Filament\Concerns\HasBackHeaderAction;
use App\Filament\Resources\Testimonials\TestimonialResource;
use Filament\Resources\Pages\CreateRecord;

class CreateTestimonial extends CreateRecord
{
    use HasBackHeaderAction;

    protected static string $resource = TestimonialResource::class;

    protected function getHeaderActions(): array
    {
        return $this->withBackHeaderAction();
    }
}
