export type Redemption = {
    id: string;
    code: string;
    claimed_at: string;
    user: {
        id: string;
        name: string;
        email: string;
    };
};
