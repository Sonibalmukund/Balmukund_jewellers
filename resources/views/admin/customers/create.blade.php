@extends('layouts.app', [
    'pageTitle' => 'Add Customer',
    'breadcrumbs' => ['Dashboard' => route('admin.dashboard'), 'Customers' => route('admin.customers.index'), 'Add Customer' => null],
])

@section('content')
    <x-ui.page-heading title="Add customer" kicker="New profile" subtitle="Create a customer without automatically creating login credentials.">
        <x-slot:actions><a href="{{ route('admin.customers.index') }}" class="btn btn-outline-secondary d-inline-flex align-items-center gap-2"><x-ui.icon name="back" /> Back</a></x-slot:actions>
    </x-ui.page-heading>
    <section class="panel-card form-card">@include('admin.customers._form')</section>
@endsection
