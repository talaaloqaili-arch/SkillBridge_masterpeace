<div class="flash-stack" data-flash-stack role="region" aria-label="Notifications">
  @if(session('success'))
    <div class="flash flash-toast flash-success" role="status" aria-live="polite" aria-atomic="true" data-autohide>
      <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
      <span>{{ session('success') }}</span>
      <button class="flash-x" type="button" aria-label="Dismiss notification"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
    </div>
  @endif
  @if(session('error'))
    <div class="flash flash-toast flash-error" role="alert" aria-live="assertive" aria-atomic="true">
      <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
      <span>{{ session('error') }}</span>
      <button class="flash-x" type="button" aria-label="Dismiss notification"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
    </div>
  @endif
  @if(session('warning'))
    <div class="flash flash-toast flash-warn" role="status" aria-live="polite" aria-atomic="true">
      <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
      <span>{{ session('warning') }}</span>
      <button class="flash-x" type="button" aria-label="Dismiss notification"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
    </div>
  @endif
  @if(session('info'))
    <div class="flash flash-toast flash-info" role="status" aria-live="polite" aria-atomic="true">
      <i class="fa-solid fa-circle-info" aria-hidden="true"></i>
      <span>{{ session('info') }}</span>
      <button class="flash-x" type="button" aria-label="Dismiss notification"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
    </div>
  @endif
  @if($errors->any() && ! ($hideErrorSummary ?? false))
    <div class="flash flash-toast flash-error" role="alert" aria-live="assertive" aria-atomic="true">
      <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
      <div>
        <strong>Please fix the following:</strong>
        <ul>
          @foreach($errors->all() as $message)
            <li>{{ $message }}</li>
          @endforeach
        </ul>
      </div>
      <button class="flash-x" type="button" aria-label="Dismiss notification"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
    </div>
  @endif
</div>
