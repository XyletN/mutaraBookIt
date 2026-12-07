export interface AuthUser {
    id: number;
    name: string;
    display_name: string;
    email: string;
    role: 'admin' | 'lecturer' | 'student';
    role_label: string;
    is_active: boolean;
    email_verified: boolean;
    phone?: string | null;
    academic_title?: string | null;
    photo_url?: string | null;
    classroom?: string | null;
    study_program?: string | null;
    identifier?: string | null;
}

export interface AppNotification {
    id: string;
    data: {
        title?: string;
        message?: string;
        category?: string;
        url?: string | null;
    };
    read_at?: string | null;
    created_at: string;
}

export interface SharedProps {
    auth: {
        user: AuthUser | null;
        unread_notifications: number;
        notifications: AppNotification[];
        dashboard_url: string | null;
    };
    flash: {
        success?: string | null;
        error?: string | null;
        status?: string | null;
        iot_token?: string | null;
        iot_device_uid?: string | null;
    };
    app: {
        name: string;
        campus_name: string;
        campus_short_name: string;
        campus_tagline: string;
        logo_url?: string | null;
        content: {
            home_hero_badge: string;
            home_hero_subtitle: string;
            home_how_eyebrow: string;
            home_how_title: string;
            home_how_lecturer: string;
            home_how_student: string;
            group_booking_title: string;
            group_booking_steps: string;
            group_booking_note: string;
        };
        timezone: string;
        rules: {
            student_threshold: number;
            student_deadline_minutes: number;
            checkin_open_minutes: number;
            no_show_minutes: number;
        };
    };
    [key: string]: unknown;
}

export interface Room {
    id: number;
    name: string;
    code: string;
    type: string;
    type_label: string;
    building: string;
    floor: string;
    room_number: string;
    location: string;
    description?: string | null;
    capacity: number;
    facilities: string[];
    photo_url?: string | null;
    is_active: boolean;
    status?: 'empty' | 'scheduled' | 'in_use';
    status_label?: string;
    iot_occupied: boolean;
    iot_last_seen_at?: string | null;
    unauthorised_occupancy: boolean;
    current_booking?: BookingSummary | null;
    next_booking?: BookingSummary | null;
    qr_image_url?: string;
    qr_target_url?: string;
    archived?: boolean;
}

export interface BookingSummary {
    reference: string;
    date: string;
    start_time: string;
    end_time: string;
    course?: string | null;
    class?: string | null;
    lecturer?: string | null;
    status: string;
    source: string;
}

export interface Booking {
    id: number;
    reference: string;
    date: string;
    date_label: string;
    start_time: string;
    end_time: string;
    status: string;
    status_label: string;
    source: string;
    source_label: string;
    notes?: string | null;
    checked_in_at?: string | null;
    checked_out_at?: string | null;
    cancelled_at?: string | null;
    cancellation_reason?: string | null;
    checkin_opens_at: string;
    checkin_deadline: string;
    checkin_open: boolean;
    can_cancel: boolean;
    can_check_in: boolean;
    room: Room;
    lecturer?: { id: number; name: string; email: string } | null;
    class?: { id: number; name: string; program?: string | null } | null;
    course?: { id: number; code: string; name: string } | null;
    students: Array<{ id: number; name: string; nim?: string | null }>;
    student_count: number;
}

export interface BookingRequest {
    id: number;
    date: string;
    date_label: string;
    start_time: string;
    end_time: string;
    status: string;
    status_label: string;
    expires_at: string;
    is_open: boolean;
    failure_reason?: string | null;
    participant_count: number;
    participant_target: number;
    participant_progress: number;
    participants: Array<{ id: number; name: string; nim?: string | null; joined_at: string }>;
    room: Room;
    lecturer: { id: number; name: string };
    class: { id: number; name: string; program?: string | null };
    course: { id: number; code: string; name: string };
    confirmed_booking?: { id: number; reference: string; status: string } | null;
    viewer_is_participant: boolean;
}

export interface Paginated<T> {
    data: T[];
    current_page: number;
    last_page: number;
    from: number | null;
    to: number | null;
    total: number;
    links: Array<{ url: string | null; label: string; active: boolean }>;
}

export interface FlashProps {
    success?: string | null;
    error?: string | null;
    status?: string | null;
}
