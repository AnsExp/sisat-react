import { useCan } from '@/hooks/use-can';
import React from 'react';

type Props = {
    permission: string;
    children: React.ReactNode;
};

export default function ProtectedComponent({ permission, children }: Props) {
    const can = useCan();
    return can(permission) ? children : null;
}
