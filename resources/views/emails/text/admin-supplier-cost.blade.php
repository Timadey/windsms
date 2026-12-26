A supplier cost looks different
==============================

The cost check found that {!! $supplier !!} is charging a different price on the {!! $route !!} route. Customer prices have not changed.

Supplier: {!! $supplier !!}
Route: {!! $route !!}
Cost set in admin: {!! $oldCost !!} per page
Cost seen: {!! $newCost !!} per page
Seen from: {!! $source !!}
Customer price now: {!! $customerPrice !!} ({!! $markup !!} markup)
Price at the new cost: {!! $newPrice !!}

Review and confirm: {!! $adminUrl !!}

Nothing changes until you confirm in admin.

