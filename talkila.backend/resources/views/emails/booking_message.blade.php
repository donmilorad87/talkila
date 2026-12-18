@component('mail::message')
    {!! __('BOOKING_MESSAGE', [
       'teacher_name'    => e($teacher_name),
       'talk_headline'   => e($talk_headline),
       'student_name'    => e($student_name),
       'from'            => date('m.d.Y H:i', strtotime($booking_start_call)),
       'to'              => date('m.d.Y H:i', strtotime($booking_end_call)),
       'booking_message' => e($booking_message)
    ])!!}
    {{ config('app.name') }}
@endcomponent
