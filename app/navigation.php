<?php
declare(strict_types=1);

// Each route is also its icon and view name. Omit groups without accessible pages.
function officeNavigation(string $role): array
{
    $groups = [
        'Workspace' => ['overview'=>'Overview', 'history'=>'Activity'],
        'Production' => ['yard'=>'Production & stock', 'timesheet'=>'Hourly production', 'materials'=>'Material inventory', 'mixtures'=>'Mixtures'],
        'Commercial' => ['quotations'=>'Quotations', 'orders'=>'Orders & dispatch', 'customers'=>'Customers', 'purchasing'=>'Purchasing', 'margins'=>'Prices & margins', 'expenses'=>'Expenses', 'profit'=>'Profit & Loss'],
        'Website' => ['videos'=>'Videos'],
        'People' => ['employees'=>'Employees', 'attendance'=>'Attendance register', 'roles'=>'Job roles', 'users'=>'Staff accounts'],
    ];
    $permissions = ['quotations'=>'quote', 'videos'=>'save_video', 'customers'=>'customer', 'purchasing'=>'pricing', 'margins'=>'selling', 'expenses'=>'expense', 'profit'=>'selling', 'employees'=>'employee', 'attendance'=>'attendance', 'roles'=>'job_role', 'users'=>'create'];
    foreach ($groups as $group=>$links) {
        foreach ($links as $route=>$label) {
            if (isset($permissions[$route]) && !permitted($role, $permissions[$route])) {
                unset($groups[$group][$route]);
            }
        }
    }
    return array_filter($groups);
}
