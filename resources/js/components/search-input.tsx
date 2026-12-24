import { Search } from 'lucide-react';
import type { ComponentProps } from 'react';
import {
    InputGroup,
    InputGroupAddon,
    InputGroupInput,
} from '@/components/ui/input-group';

/** Search box of a list. `className` sizes the whole box. */
export default function SearchInput({
    className,
    ...props
}: ComponentProps<'input'>) {
    return (
        <InputGroup className={className}>
            <InputGroupAddon>
                <Search />
            </InputGroupAddon>
            <InputGroupInput type="search" {...props} />
        </InputGroup>
    );
}
