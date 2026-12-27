@if (auth()->user()->isOrganizer() || auth()->user()->isAdmin() || auth()->user()->managedClubIds(['representative', 'treasurer', 'expense_reviewer']) !== [])
    <li><a class="dropdown-item d-flex align-items-center gap-2" href="{{ route('expenses.index') }}"><x-icon name="file-text" size="15" />Expense claims</a></li>
@endif