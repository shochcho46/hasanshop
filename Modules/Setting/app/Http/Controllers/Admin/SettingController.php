<?php

namespace Modules\Setting\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Modules\Setting\Http\Requests\SettingsFormRequest;
use Modules\Setting\Services\SettingService;
use Modules\Setting\Support\SettingSchema;

class SettingController extends Controller
{
    public function __construct(private readonly SettingService $settings) {}

    public function index(): RedirectResponse
    {
        return redirect()->route('admin.settings.edit', 'general');
    }

    public function edit(string $group): View
    {
        $values = $this->settings->group($group);
        $fields = [];

        foreach (SettingSchema::fields($group) as $key => $field) {
            $full = "{$group}.{$key}";
            $field['key'] = $key;
            $field['saved'] = $this->settings->has($full);

            // Secrets are never sent back to the browser.
            $field['value'] = $field['type'] === 'secret' ? null : $values[$key];
            $field['url'] = $field['type'] === 'file' ? $this->settings->fileUrl($full) : null;

            if (($field['options'] ?? null) === 'timezones') {
                $field['options'] = array_combine(timezone_identifiers_list(), timezone_identifiers_list());
            }

            $fields[$key] = $field;
        }

        return view('setting::admin.edit', [
            'group' => $group,
            'groups' => collect(SettingSchema::groups())->mapWithKeys(fn ($g) => [$g => SettingSchema::groupMeta($g)])->all(),
            'fields' => $fields,
        ]);
    }

    public function update(string $group): RedirectResponse
    {
        /** @var SettingsFormRequest $request */
        $request = app(SettingSchema::requestClass($group)); // resolving validates (422 / redirect back on failure)

        $this->settings->saveGroupForm($group, $request->settingValues(), $request->clearedKeys());

        return redirect()
            ->route('admin.settings.edit', $group)
            ->with(['message' => __('setting::settings.saved', ['group' => SettingSchema::groupMeta($group)['label']]), 'alert-type' => 'success']);
    }
}
