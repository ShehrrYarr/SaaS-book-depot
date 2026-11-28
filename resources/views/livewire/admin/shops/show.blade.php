<div>
    <x-page-header :title="$shop->name" :breadcrumbs="['Super Admin' => route('admin.dashboard'), 'Shops' => route('admin.shops.index'), $shop->name => null]">
        <x-slot:actions>
            <a href="{{ $shop->loginUrl() }}" target="_blank" rel="noopener" class="btn btn-sm btn-light">
                <i class="ri-external-link-line me-1"></i>Sign-in page
            </a>
            <form method="POST" action="{{ route('admin.shops.impersonate', $shop) }}">
                @csrf
                <button type="submit" class="btn btn-sm btn-primary">
                    <i class="ri-user-shared-line me-1"></i>Sign in as Shop Admin
                </button>
            </form>
        </x-slot:actions>
    </x-page-header>

    @if ($newCredentials)
        <div class="alert alert-success" role="alert">
            <h6 class="alert-heading fw-semibold">Shop created: send these sign-in details to the shop admin</h6>
            <dl class="row mb-2 fs-13">
                <dt class="col-sm-3">Sign-in page</dt><dd class="col-sm-9"><code>{{ $shop->loginUrl() }}</code></dd>
                <dt class="col-sm-3">Email</dt><dd class="col-sm-9"><code>{{ $newCredentials['email'] }}</code></dd>
                <dt class="col-sm-3">Password</dt><dd class="col-sm-9"><code>{{ $newCredentials['password'] }}</code></dd>
            </dl>
            <p class="mb-0 fs-12">This password isn’t shown again. You can reset it later from the staff list below.</p>
        </div>
    @endif

    @if ($revealedPassword)
        <div class="alert alert-warning d-flex align-items-start gap-3" role="alert">
            <i class="ri-key-2-line fs-4"></i>
            <div class="flex-grow-1 fs-13">
                New password for <strong>{{ $revealedPassword['name'] }}</strong> ({{ $revealedPassword['email'] }}):
                <code class="fs-14">{{ $revealedPassword['password'] }}</code>.
                Share it with them now; it isn’t shown again. Their other devices have been signed out.
            </div>
            <button type="button" class="btn-close" aria-label="Dismiss" wire:click="dismissPassword"></button>
        </div>
    @endif

    <div class="row g-4">
        <div class="col-xl-8 vstack gap-4">
            {{-- Details --}}
            <div class="card mb-0">
                <div class="card-header"><h5 class="card-title mb-0">Shop details</h5></div>
                <div class="card-body">
                    <form wire:submit="saveDetails" novalidate>
                        <div class="row g-4">
                            <div class="col-md-7"><x-form.input name="name" label="Shop name" required /></div>
                            <div class="col-md-5">
                                <x-form.input name="slug" label="Shop code" required prefix="/shop/" autocapitalize="none" spellcheck="false"
                                              hint="Changing it changes the sign-in address staff use." />
                            </div>
                            <div class="col-md-6"><x-form.input name="phone" label="Phone" type="tel" /></div>
                            <div class="col-md-6"><x-form.input name="email" label="Email" type="email" /></div>
                            <div class="col-md-4"><x-form.input name="city" label="City" /></div>
                            <div class="col-md-8"><x-form.input name="address" label="Address" /></div>
                            <div class="col-md-6"><x-form.input name="ntn" label="NTN" /></div>
                            <div class="col-md-6"><x-form.input name="strn" label="STRN" /></div>
                            <div class="col-12">
                                <label class="form-label" for="shop-logo">Logo</label>
                                <div class="hstack gap-3 align-items-start">
                                    @if ($logo && ! $errors->has('logo'))
                                        <img src="{{ $logo->temporaryUrl() }}" alt="New logo preview" class="avatar avatar-xl rounded-2 border object-fit-contain bg-light">
                                    @else
                                        <x-shop-avatar :shop="$shop" size="xl" class="border" />
                                    @endif
                                    <div class="flex-grow-1">
                                        <input type="file" id="shop-logo" accept="image/png,image/jpeg,image/webp" wire:model="logo"
                                               @class(['form-control', 'is-invalid' => $errors->has('logo')])>
                                        @error('logo') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                        <div class="form-text">PNG, JPG or WebP, up to 1 MB.
                                            @if ($shop->logo_path)
                                                <button type="button" class="btn btn-link btn-sm p-0 align-baseline text-danger" wire:click="removeLogo">Remove current logo</button>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="text-end mt-4">
                            <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="saveDetails, logo">
                                <span wire:loading wire:target="saveDetails" class="spinner-border spinner-border-sm me-1" role="status"></span>
                                Save details
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            {{-- Staff --}}
            <div class="card mb-0">
                <div class="card-header hstack">
                    <h5 class="card-title mb-0 flex-grow-1">Staff accounts <span class="badge bg-light text-muted ms-1">{{ $staff->count() }}</span></h5>
                    <span class="fs-12 text-muted">The shop admin manages staff from the shop’s own app.</span>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead class="table-light">
                                <tr><th>Name</th><th>Role</th><th>Status</th><th>Last sign-in</th><th class="text-end"><span class="visually-hidden">Actions</span></th></tr>
                            </thead>
                            <tbody>
                                @foreach ($staff as $member)
                                    <tr wire:key="staff-{{ $member->id }}">
                                        <td>
                                            <span class="d-block fw-semibold">{{ $member->name }}</span>
                                            <span class="d-block fs-12 text-muted">{{ $member->email }}</span>
                                        </td>
                                        <td>{{ $member->roles->first()?->name ?? '—' }}</td>
                                        <td>
                                            <span @class(['badge', 'bg-success-subtle text-success' => $member->is_active, 'bg-secondary-subtle text-secondary' => ! $member->is_active])>
                                                {{ $member->is_active ? 'Active' : 'Deactivated' }}
                                            </span>
                                        </td>
                                        <td class="text-muted fs-12">{{ $member->last_login_at?->diffForHumans() ?? 'Never' }}</td>
                                        <td class="text-end text-nowrap">
                                            <button type="button" class="btn btn-sm btn-light"
                                                    x-on:click="BookDepot.confirm({ title: @js("Reset {$member->name}’s password?"), text: 'A new password is generated and shown once. Their other devices are signed out.', confirmText: 'Reset password', danger: false }).then(ok => ok && $wire.resetPassword({{ $member->id }}))">
                                                <i class="ri-key-2-line"></i><span class="d-none d-lg-inline ms-1">Reset password</span>
                                            </button>
                                            @if ($member->is_active)
                                                <form method="POST" action="{{ route('admin.shops.impersonate', $shop) }}" class="d-inline">
                                                    @csrf
                                                    <input type="hidden" name="user_id" value="{{ $member->id }}">
                                                    <button type="submit" class="btn btn-sm btn-light" x-tooltip="@js('Sign in as '.$member->name)">
                                                        <i class="ri-user-shared-line"></i>
                                                    </button>
                                                </form>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            {{-- Activity --}}
            <div class="card mb-0">
                <div class="card-header hstack">
                    <h5 class="card-title mb-0 flex-grow-1">Support &amp; platform activity</h5>
                    <a href="{{ route('admin.activity', ['shop' => $shop->id]) }}" wire:navigate class="fs-13">See all</a>
                </div>
                <div class="card-body p-0">
                    <ul class="list-group list-group-flush">
                        @forelse ($activity as $entry)
                            <li class="list-group-item hstack gap-3 align-items-start" wire:key="log-{{ $entry->id }}">
                                <span @class(['avatar avatar-sm avatar-title rounded-circle flex-shrink-0',
                                    'bg-primary-subtle text-primary' => $entry->actor_type === 'admin',
                                    'bg-success-subtle text-success' => $entry->actor_type === 'user',
                                    'bg-secondary-subtle text-secondary' => $entry->actor_type === 'system'])>
                                    <i class="{{ $entry->actor_type === 'admin' ? 'ri-shield-star-line' : ($entry->actor_type === 'user' ? 'ri-user-line' : 'ri-robot-2-line') }}"></i>
                                </span>
                                <div class="flex-grow-1">
                                    <div>{{ $entry->description }}</div>
                                    <div class="fs-12 text-muted">{{ $entry->actor_name }} · {{ $entry->created_at->format('j M Y, g:i a') }}</div>
                                </div>
                            </li>
                        @empty
                            <li class="list-group-item text-center text-muted py-6">Nothing recorded yet.</li>
                        @endforelse
                    </ul>
                </div>
            </div>
        </div>

        <div class="col-xl-4 vstack gap-4">
            {{-- Usage (counts only: the shop's sales values stay with the shop) --}}
            <div class="card mb-0">
                <div class="card-header hstack">
                    <h5 class="card-title mb-0 flex-grow-1">Usage</h5>
                    <span class="text-muted fs-12">{{ $usage['last_sale'] ? 'Last sale '.$usage['last_sale']->diffForHumans() : 'No sales yet' }}</span>
                </div>
                <div class="card-body">
                    <div class="row g-3 text-center">
                        <div class="col-4">
                            <div class="fs-5 fw-semibold">{{ number_format($usage['invoices_month']) }}</div>
                            <div class="text-muted fs-12">Invoices this month</div>
                        </div>
                        <div class="col-4">
                            <div class="fs-5 fw-semibold">{{ number_format($usage['invoices_total']) }}</div>
                            <div class="text-muted fs-12">Invoices in all</div>
                        </div>
                        <div class="col-4">
                            <div class="fs-5 fw-semibold">{{ number_format($usage['open_shifts']) }}</div>
                            <div class="text-muted fs-12">Shifts open now</div>
                        </div>
                        <div class="col-6">
                            <div class="fs-5 fw-semibold">{{ number_format($usage['products']) }}</div>
                            <div class="text-muted fs-12">Items in the catalog</div>
                        </div>
                        <div class="col-6">
                            <div class="fs-5 fw-semibold">{{ number_format($usage['customers']) }}</div>
                            <div class="text-muted fs-12">Customers and schools</div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Subscription --}}
            <div class="card mb-0">
                <div class="card-header hstack">
                    <h5 class="card-title mb-0 flex-grow-1">Subscription</h5>
                    <x-shop-status :shop="$shop" />
                </div>
                <div class="card-body vstack gap-4">
                    @if ($shop->status === \App\Enums\ShopStatus::Suspended)
                        <div class="alert alert-danger mb-0 fs-13">
                            Suspended {{ $shop->suspended_at?->diffForHumans() }}.
                            @if ($shop->suspension_reason) Reason: {{ $shop->suspension_reason }} @endif
                        </div>
                    @endif

                    <form wire:submit="saveSubscription" class="vstack gap-4" novalidate>
                        @if ($shop->status !== \App\Enums\ShopStatus::Suspended)
                            <div class="btn-group w-100" role="group" aria-label="Subscription status">
                                @foreach ([\App\Enums\ShopStatus::Trial, \App\Enums\ShopStatus::Active] as $option)
                                    <input type="radio" class="btn-check" id="status-{{ $option->value }}" value="{{ $option->value }}" wire:model="status">
                                    <label class="btn btn-outline-primary" for="status-{{ $option->value }}">{{ $option->label() }}</label>
                                @endforeach
                            </div>
                        @endif
                        <div>
                            <x-form.input name="planName" label="Plan" list="plan-options" />
                            <datalist id="plan-options">
                                @foreach ($plans as $plan) <option value="{{ $plan }}"></option> @endforeach
                            </datalist>
                        </div>
                        <div>
                            <label class="form-label" for="f-expiresAt">Access until</label>
                            <div wire:ignore x-data="datePicker()">
                                <input type="text" id="f-expiresAt" class="form-control" placeholder="No expiry" autocomplete="off" wire:model="expiresAt">
                            </div>
                            @error('expiresAt') <div class="text-danger fs-12 mt-1">{{ $message }}</div> @enderror
                        </div>
                        <button type="submit" class="btn btn-primary">Save subscription</button>
                    </form>

                    <div>
                        <span class="form-label d-block">Quick extend</span>
                        <div class="btn-group w-100" role="group" aria-label="Extend access">
                            <button type="button" class="btn btn-light" wire:click="extend('1m')">+1 month</button>
                            <button type="button" class="btn btn-light" wire:click="extend('3m')">+3 months</button>
                            <button type="button" class="btn btn-light" wire:click="extend('1y')">+1 year</button>
                        </div>
                    </div>

                    <hr class="my-0">

                    @if ($shop->status === \App\Enums\ShopStatus::Suspended)
                        <button type="button" class="btn btn-success w-100"
                                x-on:click="BookDepot.confirm({ title: @js("Reactivate {$shop->name}?"), text: 'Its staff can sign in again.', confirmText: 'Reactivate', danger: false }).then(ok => ok && $wire.reactivate())">
                            <i class="ri-play-circle-line me-1"></i>Reactivate shop
                        </button>
                    @else
                        <div>
                            <label class="form-label" for="f-suspensionReason">Suspension reason <span class="text-muted fs-12">(optional, internal)</span></label>
                            <input type="text" id="f-suspensionReason" class="form-control" wire:model="suspensionReason" placeholder="e.g. Payment overdue">
                        </div>
                        <button type="button" class="btn btn-outline-danger w-100"
                                x-on:click="BookDepot.confirm({ title: @js("Suspend {$shop->name}?"), text: 'All of its staff are signed out and can’t sign in until you reactivate it. Its data is kept.', confirmText: 'Suspend shop' }).then(ok => ok && $wire.suspend())">
                            <i class="ri-pause-circle-line me-1"></i>Suspend shop
                        </button>
                    @endif
                </div>
            </div>

            {{-- Sign-in link --}}
            <div class="card mb-0">
                <div class="card-header"><h5 class="card-title mb-0">Staff sign-in</h5></div>
                <div class="card-body">
                    <p class="text-muted fs-13">Staff open this address, or type the shop code <strong>{{ $shop->slug }}</strong> on the home page.</p>
                    <div class="input-group">
                        <input type="text" class="form-control font-monospace fs-12" value="{{ $shop->loginUrl() }}" readonly aria-label="Sign-in address">
                        <button type="button" class="btn btn-light" x-tooltip="'Copy'"
                                x-on:click="navigator.clipboard.writeText(@js($shop->loginUrl())).then(() => BookDepot.toast({ message: 'Sign-in address copied.' }))">
                            <i class="ri-file-copy-line"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
