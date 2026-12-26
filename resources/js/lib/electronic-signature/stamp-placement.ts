/** Size of the visible stamp, in points. */
export const STAMP = { width: 140, height: 42 };

/** Smallest distance from the stamp to the edges of the page. */
const MARGIN = 18;

/** Size in points of a page as it is seen, already turned. */
export type PageSize = { width: number; height: number };

/** A place of the page, in points from its lower left corner. */
export type Point = { x: number; y: number };

/**
 * Where the stamp goes, from 0 to 1 along the space it can move in: from
 * left to right and from bottom to top. It is valid for any size of page.
 */
export type StampPosition = Point;

const clamp = (value: number) => Math.min(1, Math.max(0, value));

/** The space the stamp can move in. */
function freeSpace(page: PageSize): PageSize {
    return {
        width: Math.max(0, page.width - 2 * MARGIN - STAMP.width),
        height: Math.max(0, page.height - 2 * MARGIN - STAMP.height),
    };
}

/**
 * The lower left corner of the stamp in the page as it is seen. The preview
 * and the signature share it, so they always match.
 */
export function placeStamp(page: PageSize, position: StampPosition): Point {
    const free = freeSpace(page);

    return {
        x: MARGIN + free.width * position.x,
        y: MARGIN + free.height * position.y,
    };
}

/** The position with the stamp centered on a point, without leaving the page. */
export function positionAt(page: PageSize, center: Point): StampPosition {
    const free = freeSpace(page);

    return {
        x: clamp((center.x - STAMP.width / 2 - MARGIN) / (free.width || 1)),
        y: clamp((center.y - STAMP.height / 2 - MARGIN) / (free.height || 1)),
    };
}
