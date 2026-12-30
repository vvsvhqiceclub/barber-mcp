<?php

namespace App\Mcp\Tools;

use App\Models\Barber;
use App\Models\Service;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
class ListServices extends Tool
{
    protected string $name = 'list_services';

    protected string $title = 'Services and barbers';

    protected string $description = 'Lists the services with their length and price, the barbers and the opening hours.';

    public function handle(): ResponseFactory
    {
        return Response::structured([
            'services' => Service::orderBy('id')->get()->map(fn ($service) => [
                'name' => $service->name,
                'minutes' => $service->minutes,
                'price_eur' => $service->price_cents / 100,
            ])->all(),
            'barbers' => Barber::orderBy('id')->pluck('name')->all(),
            'opens' => config('shop.opens'),
            'closes' => config('shop.closes'),
        ]);
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return [
            'services' => $schema->array()->items($schema->object([
                'name' => $schema->string()->required(),
                'minutes' => $schema->integer()->required(),
                'price_eur' => $schema->number()->required(),
            ]))->required(),
            'barbers' => $schema->array()->items($schema->string())->required(),
            'opens' => $schema->string()->required(),
            'closes' => $schema->string()->required(),
        ];
    }
}
