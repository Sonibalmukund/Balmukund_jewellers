@extends('layouts.app', [
    'pageTitle' => 'Edit Customer',
    'breadcrumbs' => ['Dashboard' => route('admin.dashboard'), 'Customers' => route('admin.customers.index'), $customer->display_name => route('admin.customers.show', $customer), 'Edit' => null],
])

@section('content')
    <x-ui.page-heading :title="'Edit '.$customer->display_name" kicker="Customer profile" subtitle="Update bilingual identity and contact information.">
        <x-slot:actions><a href="{{ route('admin.customers.show', $customer) }}" class="btn btn-outline-secondary d-inline-flex align-items-center gap-2"><x-ui.icon name="back" /> Back</a></x-slot:actions>
    </x-ui.page-heading>
    <section class="panel-card form-card">@include('admin.customers._form', ['customer' => $customer])</section>
@endsection
