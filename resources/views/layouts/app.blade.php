<x-layouts.app :title="View::hasSection('title') ? html_entity_decode(View::getSection('title'), ENT_QUOTES | ENT_HTML5, 'UTF-8') : ($title ?? 'ERP System')" :breadcrumbs="$breadcrumbs ?? ['CRM' => route('crm.dashboard'), 'Activity Calendar' => '']">
    @yield('content')
</x-layouts.app>
