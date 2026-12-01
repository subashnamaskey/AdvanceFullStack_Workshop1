<x-alert type="errors" />
<div class="form-grid">
    <x-form-input class="full-field" name="name" label="Full name" :value="$student->name ?? ''" autocomplete="name" required maxlength="255" placeholder="e.g. Maya Sharma" hint="Enter the name the student uses in official records." />
    <x-form-input name="email" label="Email address" type="email" :value="$student->email ?? ''" autocomplete="email" required maxlength="255" placeholder="maya@example.com" />
    <x-form-input name="phone" label="Phone number" type="tel" :value="$student->phone ?? ''" autocomplete="tel" required maxlength="20" placeholder="+977 9800000000" />
    <x-form-input name="date_of_birth" label="Date of birth" type="date" :value="isset($student) ? $student->date_of_birth?->format('Y-m-d') : ''" :max="now()->toDateString()" />
    <x-form-textarea name="address" label="Address" :value="$student->address ?? ''" maxlength="500" placeholder="Street, city, and any useful directions" hint="Optional. Up to 500 characters." />
</div>
