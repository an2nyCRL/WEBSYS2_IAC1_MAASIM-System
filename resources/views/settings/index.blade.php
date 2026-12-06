<x-app-layout>
    <x-page-heading title="Settings" description="Choose how MAASIM looks and behaves for you. These apply to your own screen only." eyebrow="Your account" />

    <div class="settings-grid" x-data="preferences">
        <div class="form-stack">
            <section class="panel" aria-labelledby="appearance-heading">
                <div class="panel-heading"><h2 id="appearance-heading">Display</h2><x-icon name="settings"/></div>
                <div class="panel-body settings-list">
                    <fieldset class="settings-field">
                        <legend class="form-label">Theme</legend>
                        <p class="form-help" id="theme-help">Light, dark, or follow your device setting.</p>
                        <div class="choice-row" role="radiogroup" aria-describedby="theme-help">
                            <label class="choice"><input type="radio" name="theme" value="light" x-model="prefs.theme" @change="save()"><span>Light</span></label>
                            <label class="choice"><input type="radio" name="theme" value="dark" x-model="prefs.theme" @change="save()"><span>Dark</span></label>
                            <label class="choice"><input type="radio" name="theme" value="system" x-model="prefs.theme" @change="save()"><span>Match my device</span></label>
                        </div>
                    </fieldset>
                    <fieldset class="settings-field">
                        <legend class="form-label">Text size</legend>
                        <p class="form-help" id="text-size-help">Makes text across the workspace larger.</p>
                        <div class="choice-row" role="radiogroup" aria-describedby="text-size-help">
                            <label class="choice"><input type="radio" name="textSize" value="normal" x-model="prefs.textSize" @change="save()"><span>Standard</span></label>
                            <label class="choice"><input type="radio" name="textSize" value="large" x-model="prefs.textSize" @change="save()"><span>Large</span></label>
                            <label class="choice"><input type="radio" name="textSize" value="larger" x-model="prefs.textSize" @change="save()"><span>Extra large</span></label>
                        </div>
                    </fieldset>
                    <fieldset class="settings-field">
                        <legend class="form-label">Density</legend>
                        <p class="form-help" id="density-help">Compact fits more on screen; comfortable has more breathing room.</p>
                        <div class="choice-row" role="radiogroup" aria-describedby="density-help">
                            <label class="choice"><input type="radio" name="density" value="comfortable" x-model="prefs.density" @change="save()"><span>Comfortable</span></label>
                            <label class="choice"><input type="radio" name="density" value="compact" x-model="prefs.density" @change="save()"><span>Compact</span></label>
                        </div>
                    </fieldset>
                </div>
            </section>

            <section class="panel" aria-labelledby="access-heading">
                <div class="panel-heading"><h2 id="access-heading">Accessibility</h2><x-icon name="shield"/></div>
                <div class="panel-body settings-list">
                    <label class="switch-row">
                        <input type="checkbox" role="switch" x-model="highContrast" @change="save()">
                        <span><strong>High contrast</strong><small>Stronger borders and focus outlines, darker secondary text.</small></span>
                    </label>
                    <label class="switch-row">
                        <input type="checkbox" role="switch" x-model="reduceMotion" @change="save()">
                        <span><strong>Reduce motion</strong><small>Turns off animations and transitions.</small></span>
                    </label>
                </div>
            </section>

            <div class="settings-actions">
                <button type="button" class="btn btn-secondary" @click="reset()">Reset to defaults</button>
                <p class="form-help" role="status" aria-live="polite" x-text="message"></p>
            </div>
        </div>

        <aside class="panel">
            <div class="panel-heading"><h2>Your account</h2><x-icon name="user"/></div>
            <div class="panel-body form-stack">
                <div class="flex items-center gap-3">
                    <div class="avatar" aria-hidden="true">{{ strtoupper(\Illuminate\Support\Str::substr($user->name, 0, 2)) }}</div>
                    <div class="min-w-0">
                        <strong class="break-anywhere">{{ $user->name }}</strong>
                        <p class="form-help break-anywhere">{{ $user->email }}</p>
                        <p class="form-help">{{ $user->role->label() }}</p>
                    </div>
                </div>
                <a href="{{ route('profile.edit') }}" class="btn btn-secondary"><x-icon name="user"/>Edit profile</a>
                <a href="{{ route('account.edit') }}" class="btn btn-secondary"><x-icon name="shield"/>Password &amp; session</a>
                <p class="form-help">Display settings are stored in this browser, so you may need to set them again on another device.</p>
            </div>
        </aside>
    </div>
</x-app-layout>
