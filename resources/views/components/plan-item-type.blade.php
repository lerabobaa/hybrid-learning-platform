@props(['type'])

<span @class(['tag', 'bg-ink-soft text-ink' => $type === \App\Enums\PlanItemType::Practice])>{{ $type->label() }}</span>
