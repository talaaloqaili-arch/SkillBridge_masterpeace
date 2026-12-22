{{-- Reusable report form. Needs $type (user|listing|message|review) and $id. --}}
<form method="POST" action="{{ route('reports.store') }}" class="stack mt" data-confirm="Send this report to the SkillBridge moderators?" data-confirm-label="Send report" data-ajax-report data-no-loading>
  @csrf
  <input type="hidden" name="reportable_type" value="{{ $type }}">
  <input type="hidden" name="reportable_id" value="{{ $id }}">
  <div class="field">
    <label for="reason-{{ $type }}-{{ $id }}">Reason</label>
    <select id="reason-{{ $type }}-{{ $id }}" name="reason" class="inp" required>
      <option value="spam">Spam</option>
      <option value="harassment">Harassment</option>
      <option value="inappropriate">Inappropriate content</option>
      <option value="fake">Fake or misleading</option>
      <option value="other">Other</option>
    </select>
  </div>
  <div class="field">
    <label for="desc-{{ $type }}-{{ $id }}">Details (optional)</label>
    <textarea id="desc-{{ $type }}-{{ $id }}" name="description" class="inp" rows="2" maxlength="1000"></textarea>
  </div>
  <button class="b b-danger sm" type="submit"><i class="fa-solid fa-flag"></i>Report</button>
  <p class="flash flash-success" data-report-status role="status" aria-live="polite" hidden></p>
</form>
