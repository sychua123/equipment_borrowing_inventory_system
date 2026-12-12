@extends('layouts.app')

@section('title', 'My Fines')

@section('content')
<div class="max-w-7xl mx-auto px-4 py-6">

    <div class="mb-6">
        <h1 class="text-2xl font-bold text-gray-900">
            My Fines
        </h1>

        <p class="mt-1 text-sm text-gray-600">
            View your overdue, damage and lost equipment fines.
        </p>
    </div>

    
    {{-- Fine summary --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">

        <div class="bg-white rounded-lg shadow p-5">
            <p class="text-sm text-gray-500">Total Fines</p>
            <p class="mt-2 text-2xl font-bold text-gray-900">
                {{ $summary['total'] }}
            </p>
        </div>

        <div class="bg-white rounded-lg shadow p-5">
            <p class="text-sm text-gray-500">Unpaid Fines</p>
            <p class="mt-2 text-2xl font-bold text-red-600">
                RM{{ number_format((float) $summary['unpaid_amount'], 2) }}
            </p>
        </div>

        <div class="bg-white rounded-lg shadow p-5">
            <p class="text-sm text-gray-500">Paid Fines</p>
            <p class="mt-2 text-2xl font-bold text-green-600">
                RM{{ number_format((float) $summary['paid_amount'], 2) }}
            </p>
        </div>

    </div>

    {{-- Fine records --}}
    <div class="bg-white rounded-lg shadow overflow-hidden">

        <div class="px-5 py-4 border-b">
            <h2 class="text-lg font-semibold text-gray-900">
                Fine Records
            </h2>
        </div>

        @if ($fines->isEmpty())

            <div class="p-8 text-center">
                <p class="text-gray-500">
                    You currently have no fine records.
                </p>
            </div>

        @else

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">

                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-5 py-3 text-left text-xs font-medium text-gray-500 uppercase">
                                Equipment
                            </th>

                            <th class="px-5 py-3 text-left text-xs font-medium text-gray-500 uppercase">
                                Fine Type
                            </th>

                            <th class="px-5 py-3 text-left text-xs font-medium text-gray-500 uppercase">
                                Amount
                            </th>

                            <th class="px-5 py-3 text-left text-xs font-medium text-gray-500 uppercase">
                                Assessment
                            </th>

                            <th class="px-5 py-3 text-left text-xs font-medium text-gray-500 uppercase">
                                Payment Status
                            </th>

                            <th class="px-5 py-3 text-left text-xs font-medium text-gray-500 uppercase">
                                Issued Date
                            </th>
                            <th class="px-5 py-3 text-left text-xs font-medium text-gray-500 uppercase">
                                Action
                            </th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-gray-200">

                        @foreach ($fines as $fine)

                            <tr>
                                <td class="px-5 py-4 text-sm text-gray-900">
                                    {{ $fine->borrowingItem?->equipment?->equipment_name ?? 'Equipment unavailable' }}
                                </td>

                                <td class="px-5 py-4 text-sm">
                                    {{ ucfirst($fine->fine_type) }}
                                </td>

                                <td class="px-5 py-4 text-sm font-semibold text-gray-900">
                                    RM{{ number_format((float) $fine->fine_amount, 2) }}
                                </td>

                                <td class="px-5 py-4 text-sm">
                                    {{ ucfirst(str_replace('_', ' ', $fine->assessment_status)) }}
                                </td>

                                <td class="px-5 py-4 text-sm">
                                    @if ($fine->payment_status === 'paid')
                                        <span class="px-2 py-1 rounded bg-green-100 text-green-700">
                                            Paid
                                        </span>
                                    @else
                                        <span class="px-2 py-1 rounded bg-red-100 text-red-700">
                                            Unpaid
                                        </span>
                                    @endif
                                </td>

                                <td class="px-5 py-4 text-sm text-gray-600">
                                    {{ $fine->issued_at?->format('d M Y') ?? '-' }}
                                </td>
                                <td class="px-5 py-4 text-sm">
                                    @if (
                                        in_array($fine->assessment_status, ['not_required', 'assessed'], true) &&
                                        $fine->payment_status !== 'paid' &&
                                        (float) $fine->fine_amount > 0
                                    )
                                        <form action="{{ route('fines.checkout', $fine) }}" method="POST">
                                            @csrf

                                            <button
                                                type="submit"
                                                class="px-3 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 transition"
                                            >
                                                Pay RM{{ number_format((float) $fine->fine_amount, 2) }}
                                            </button>
                                        </form>

                                    @elseif ($fine->payment_status === 'paid')

                                        <span class="text-green-600 font-medium">
                                            Fully Paid
                                        </span>

                                    @elseif ($fine->assessment_status === 'pending')

                                        <span class="text-gray-500">
                                            Awaiting Assessment
                                        </span>

                                    @else

                                        <span class="text-gray-500">
                                            No Payment Required
                                        </span>

                                    @endif
                                </td>
                            </tr>

                        @endforeach

                    </tbody>
                </table>
            </div>

            <div class="px-5 py-4">
                {{ $fines->links() }}
            </div>

        @endif

    </div>

</div>
@endsection
