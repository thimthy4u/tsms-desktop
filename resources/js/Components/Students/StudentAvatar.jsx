import React from "react";
import { Avatar } from "antd";
import { UserOutlined } from "@ant-design/icons";

export default function StudentAvatar({
    student = null,
    src = null,
    gender = null,
    size = 36,
    style = {},
}) {
    const resolvedSrc = src ?? student?.avatar_url ?? null;
    const resolvedGender = gender ?? student?.gender ?? null;

    if (resolvedSrc) {
        return (
            <Avatar
                size={size}
                src={resolvedSrc}
                style={{
                    flexShrink: 0,
                    ...style,
                }}
            />
        );
    }

    const genderFallback =
        resolvedGender === "male"
            ? "/assets/male.svg"
            : resolvedGender === "female"
              ? "/assets/female.svg"
              : null;

    if (genderFallback) {
        return (
            <Avatar
                size={size}
                src={genderFallback}
                style={{
                    flexShrink: 0,
                    backgroundColor: "transparent",
                    ...style,
                }}
            />
        );
    }

    return (
        <Avatar
            size={size}
            icon={<UserOutlined />}
            style={{
                backgroundColor: "#f0f2f5",
                color: "#6b7780",
                flexShrink: 0,
                ...style,
            }}
        />
    );
}
