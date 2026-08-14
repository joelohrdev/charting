export type Role = 'teacher' | 'student';

export type User = {
    id: number;
    name: string;
    email: string;
    avatar?: string;
    email_verified_at: string | null;
    is_admin: boolean;
    role: Role | null;
    teacher_id: number | null;
    created_at: string;
    updated_at: string;
    [key: string]: unknown;
};

export type Abilities = {
    viewTeacherPages: boolean;
    viewStudentPages: boolean;
    importPatients: boolean;
    /** Signing in as another user — local development only. */
    impersonate: boolean;
};

/** The administrator behind the session, when signed in as someone else. */
export type Impersonator = {
    id: number;
    name: string;
};

export type Auth = {
    user: User;
    abilities: Abilities | null;
    impersonator: Impersonator | null;
};

export type TwoFactorConfigContent = {
    title: string;
    description: string;
    buttonText: string;
};
