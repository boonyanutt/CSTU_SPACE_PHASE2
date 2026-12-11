<form method="POST" action="{{ route('groups.topic2.confirm', $topic2Group) }}" class="mb-3">
    @csrf
    <details class="mb-2" @if(old('scope_adjustment') || $errors->has('scope_adjustment')) open @endif>
        <summary>ทำหัวข้อเดิมต่อแบบปรับขอบเขต</summary>
        <label for="topic2-scope-adjustment" class="form-label mt-2">อธิบายสิ่งที่จะลดหรือเปลี่ยน</label>
        <textarea id="topic2-scope-adjustment" name="scope_adjustment" class="form-control" maxlength="1000"
                  rows="3">{{ old('scope_adjustment') }}</textarea>
        @error('scope_adjustment')
            <div class="text-danger small mt-1">{{ $message }}</div>
        @enderror
    </details>
    <button type="submit" class="btn btn-success btn-sm">ยืนยันทำต่อหัวข้อเดิม</button>
</form>
