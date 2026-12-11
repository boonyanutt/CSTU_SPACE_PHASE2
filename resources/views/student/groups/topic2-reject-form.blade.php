<form method="POST" action="{{ route('groups.topic2.reject', $topic2Group) }}" class="mt-2 mb-3"
      onsubmit="return confirm('ยืนยันว่าจะไม่ทำหัวข้อเดิมต่อหรือไม่?')">
    @csrf
    <label for="topic2-rejection-reason" class="form-label">เหตุผลที่ไม่ดำเนินการต่อ</label>
    <div class="d-flex flex-wrap gap-2">
        <select id="topic2-rejection-reason" name="confirmation_remark" class="form-select form-select-sm w-auto" required
                onchange="const other = this.form.elements.other_remark; other.closest('div').hidden = this.value !== 'อื่น ๆ'; other.required = !other.closest('div').hidden;">
            <option value="">เลือกเหตุผล</option>
            @foreach (['เปลี่ยนหัวข้อใหม่', 'ไม่ประสงค์ดำเนินการต่อ', 'สมาชิกไม่ครบ', 'อื่น ๆ'] as $reason)
                <option value="{{ $reason }}" @selected(old('confirmation_remark') === $reason)>{{ $reason }}</option>
            @endforeach
        </select>
        <button type="submit" class="btn btn-danger btn-sm">{{ $topic2Member->topic2_confirmation_status === 'confirmed' ? 'เปลี่ยนคำตอบเป็นไม่ทำต่อ' : 'ไม่ดำเนินการต่อ' }}</button>
    </div>
    <div class="mt-2" @if(old('confirmation_remark') !== 'อื่น ๆ') hidden @endif>
        <label for="topic2-other-remark" class="form-label">ระบุเหตุผลเพิ่มเติม</label>
        <textarea id="topic2-other-remark" name="other_remark" class="form-control" maxlength="1000" rows="2"
                  @if(old('confirmation_remark') === 'อื่น ๆ') required @endif>{{ old('other_remark') }}</textarea>
    </div>
    @error('other_remark')
        <div class="text-danger small mt-1">{{ $message }}</div>
    @enderror
    @error('confirmation_remark')
        <div class="text-danger small mt-1">{{ $message }}</div>
    @enderror
</form>
