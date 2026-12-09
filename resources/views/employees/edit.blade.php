@extends('layouts.app')

@section('title', 'Edit Employee')
@section('page_title', 'Edit Employee')
@section('breadcrumb', 'People / Employees / Edit')

@section('content')
    <div class="page-head">
        <div>
            <h2>Edit {{ $employee->full_name }}</h2>
            <p>Update personal, employment and payroll details.</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('employees.show', $employee) }}" class="btn btn-light"><i class="fa-regular fa-eye"></i> View profile</a>
        </div>
    </div>

    @include('employees._form')
@endsection
